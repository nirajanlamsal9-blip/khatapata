<?php

namespace App\Http\Controllers\Books;

use App\Exceptions\Bad;
use App\Http\Controllers\Controller;
use App\Services\Companies;
use App\Support\Clock;
use App\Support\Ctx;
use App\Support\Db;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response as Page;
use Symfony\Component\HttpFoundation\Response;

/** Scanned bills and the company logo. They are kept outside the public folder and only sent to people of the company. */
class FileController extends Controller
{
    private const MAX = 5_000_000;

    private const ROOM = 1_000_000_000;

    public function screen(Ctx $ctx): Page
    {
        return Inertia::render('lists/Files', ['list' => fn () => $this->index(request(), $ctx)]);
    }

    /** The type is decided by the content, never by the name. */
    private function typeOf(string $bytes): ?array
    {
        return match (true) {
            str_starts_with($bytes, '%PDF-') => ['application/pdf', 'pdf'],
            str_starts_with($bytes, "\x89PNG\r\n\x1a\n") => ['image/png', 'png'],
            str_starts_with($bytes, "\xff\xd8\xff") => ['image/jpeg', 'jpg'],
            str_starts_with($bytes, 'RIFF') && substr($bytes, 8, 4) === 'WEBP' => ['image/webp', 'webp'],
            default => null,
        };
    }

    private function upload(Request $request, int $max): UploadedFile
    {
        $file = $request->file('file');
        if (! $file instanceof UploadedFile || ! $file->isValid() || ! $file->getSize()) {
            throw new Bad('Pick a file');
        }

        return $file->getSize() > $max ? throw new Bad('That is too large to upload', 413) : $file;
    }

    public function index(Request $request, Ctx $ctx): array
    {
        $this->allow('books.read');

        return ['rows' => $this->rows($ctx, $request->integer('document_id') ?: null)];
    }

    public function rows(Ctx $ctx, ?int $document = null): array
    {
        return Db::all('SELECT f.id, f.name, f.mime, f.size, f.created_at, f.document_id, d.number, u.name user FROM files f LEFT JOIN documents d ON d.id=f.document_id LEFT JOIN users u ON u.id=f.uploaded_by WHERE f.company_id=? AND (? IS NULL OR f.document_id=?) ORDER BY f.id DESC LIMIT 500', $ctx->co, $document, $document);
    }

    public function store(Request $request, Ctx $ctx, Companies $companies): Response
    {
        $this->allow('purchase.write');
        $companies->require($ctx->co, 'files');
        $file = $this->upload($request, self::MAX);
        $bytes = $file->get();
        [$mime, $ending] = $this->typeOf($bytes) ?? throw new Bad('Upload a PDF, PNG, JPG or WebP file');
        if (Db::one('SELECT coalesce(sum(size),0) s FROM files WHERE company_id=?', $ctx->co)['s'] + strlen($bytes) > self::ROOM) {
            throw new Bad('This company has used its 1 GB of file space');
        }
        $document = $request->integer('document_id') ? Db::own('documents', $request->integer('document_id'), $ctx->co, 'That paper')['id'] : null;
        $clean = preg_replace(['/[^\p{L}\p{M}\p{N} ._()-]/u', '/\.[^.]*$/'], '', $file->getClientOriginalName());
        $name = (trim(mb_substr($clean, 0, 100)) ?: 'file').".$ending";
        $stored = (string) Str::uuid();
        Storage::put("files/$stored", $bytes);
        $id = Db::insert('files', ['company_id' => $ctx->co, 'name' => $name, 'mime' => $mime, 'size' => strlen($bytes), 'stored_as' => $stored, 'document_id' => $document, 'uploaded_by' => $ctx->uid, 'created_at' => Clock::ms()]);
        Db::audit($ctx, 'File added', $name);

        return $this->done(['id' => $id], status: 201);
    }

    public function show(Ctx $ctx, int $id): Response
    {
        $this->allow('books.read');
        $f = Db::own('files', $id, $ctx->co, 'That file');
        if (! Storage::exists("files/{$f['stored_as']}")) {
            throw new Bad('That file was not found', 404);
        }

        return Storage::download("files/{$f['stored_as']}", $f['name'], ['Content-Type' => $f['mime'], 'Content-Security-Policy' => "default-src 'none'; sandbox"]);
    }

    public function destroy(Ctx $ctx, int $id): Response
    {
        $this->allow('approve');
        $f = Db::own('files', $id, $ctx->co, 'That file');
        Db::run('DELETE FROM files WHERE id=?', $id);
        Storage::delete("files/{$f['stored_as']}");
        Db::audit($ctx, 'File deleted', $f['name']);

        return $this->done();
    }

    // ---------- the logo

    private function setLogo(Ctx $ctx, ?string $logo, string $what): void
    {
        $old = Db::one('SELECT logo FROM companies WHERE id=?', $ctx->co)['logo'];
        Db::update('companies', $ctx->co, ['logo' => $logo]);
        if ($old) {
            Storage::delete("files/$old");
        }
        Db::audit($ctx, $what);
    }

    public function saveLogo(Request $request, Ctx $ctx): Response
    {
        $this->allow('admin');
        $bytes = $this->upload($request, 1_000_000)->get();
        if (($this->typeOf($bytes)[0] ?? null) !== 'image/png') { // the browser redraws every picture as a small PNG first
            throw new Bad('Pick a PNG, JPG or WebP picture');
        }
        $logo = (string) Str::uuid();
        Storage::put("files/$logo", $bytes);
        $this->setLogo($ctx, $logo, 'Logo changed');

        return $this->done(['logo' => $logo]);
    }

    public function dropLogo(Ctx $ctx): Response
    {
        $this->allow('admin');
        $this->setLogo($ctx, null, 'Logo removed');

        return $this->done();
    }

    public function logo(Ctx $ctx): Response
    {
        $logo = Db::one('SELECT logo FROM companies WHERE id=?', $ctx->co)['logo'];
        if (! $logo || ! Storage::exists("files/$logo")) {
            throw new Bad('No logo yet', 404);
        }

        return Storage::response("files/$logo", 'logo.png', ['Content-Type' => 'image/png', 'Content-Security-Policy' => "default-src 'none'; sandbox", 'Cache-Control' => 'private, max-age=86400']);
    }
}
