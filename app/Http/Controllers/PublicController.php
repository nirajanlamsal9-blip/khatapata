<?php

namespace App\Http\Controllers;

use App\Exceptions\Bad;
use App\Models\Post;
use App\Services\Assistant;
use App\Support\Field;
use App\Support\Input;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response as Page;

/** Pages anyone can open, the blog, and the helper chat. */
class PublicController extends Controller
{
    private const CARD = ['slug', 'title', 'summary', 'look', 'created_at'];

    public function blog(): Page
    {
        return Inertia::render('public/Blog', ['posts' => fn () => $this->posts()]);
    }

    public function article(string $slug): Page
    {
        return Inertia::render('public/Article', ['post' => $this->post($slug)]);
    }

    public function posts(): array
    {
        return Post::where('live', 1)->orderByDesc('created_at')->limit(200)->get(self::CARD)->toArray();
    }

    public function post(string $slug): array
    {
        return Post::where('slug', $slug)->where('live', 1)->first([...self::CARD, 'body'])?->toArray() ?? throw new Bad('That article was not found', 404);
    }

    public function assistant(Assistant $assistant): array
    {
        return ['ai' => $assistant->on()];
    }

    public function ask(Request $request, Assistant $assistant): array
    {
        ['messages' => $all] = Input::check($request->all(), ['messages' => Field::rows(['role' => Field::oneOf(['user', 'assistant']), 'text' => Field::need('A question', 4000)], 1, 40)]);
        $last = array_slice($all, -9);
        while ($last && $last[0]['role'] !== 'user') {
            array_shift($last);
        }
        foreach ($last as $i => $m) {
            if ($m['role'] !== ($i % 2 ? 'assistant' : 'user')) {
                $last = [];
                break;
            }
        }
        if (! $last || end($last)['role'] !== 'user' || mb_strlen(end($last)['text']) > 600) {
            throw new Bad('Ask one question at a time, in up to 600 letters');
        }

        return $assistant->answer($last, (bool) $request->user());
    }
}
