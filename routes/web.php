<?php

use App\Models\Character;
use App\Models\Diary;
use App\Models\Media;
use App\Models\User;
use App\Models\Video;
use App\Services\VideoMaker;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;

Route::redirect('/', '/diary');

// ===================================================
// 🔐 ログイン・新規登録（ログインしていない人だけ）
// ===================================================
Route::middleware('guest')->group(function () {

    Route::get('/login', function () {
        return view('login');
    })->name('login');

    Route::post('/login', function (Request $request) {
        $info = $request->validate([
            'email'    => 'required|email',
            'password' => 'required',
        ], [
            'email.required'    => 'メールアドレスを入れてください',
            'email.email'       => 'メールアドレスの形が正しくありません',
            'password.required' => 'パスワードを入れてください',
        ]);

        // メールアドレスとパスワードが合っているかチェック
        if (Auth::attempt($info, $request->boolean('remember'))) {
            $request->session()->regenerate();
            return redirect()->intended('/diary');
        }

        return back()->withErrors(['email' => 'メールアドレスかパスワードが違います'])->onlyInput('email');
    });

    Route::get('/register', function () {
        return view('register');
    });

    Route::post('/register', function (Request $request) {
        $request->validate([
            'name'     => 'required|max:50',
            'email'    => 'required|email|unique:users',
            'password' => 'required|min:8|confirmed',
        ], [
            'name.required'      => '名前を入れてください',
            'email.required'     => 'メールアドレスを入れてください',
            'email.email'        => 'メールアドレスの形が正しくありません',
            'email.unique'       => 'このメールアドレスはもう登録されています',
            'password.required'  => 'パスワードを入れてください',
            'password.min'       => 'パスワードは8文字以上にしてください',
            'password.confirmed' => 'パスワードが2回とも同じになっていません',
        ]);

        $user = User::create([
            'name'     => $request->name,
            'email'    => $request->email,
            'password' => Hash::make($request->password), // パスワードは暗号化して保存
        ]);

        Auth::login($user); // 登録したらそのままログイン

        return redirect('/diary');
    });
});

// ログアウト
Route::post('/logout', function (Request $request) {
    Auth::logout();
    $request->session()->invalidate();
    $request->session()->regenerateToken();

    return redirect('/login');
})->middleware('auth');

// ===================================================
// 📱 アプリの中身（ログインした人だけ）
// ===================================================
Route::middleware('auth')->group(function () {

    // 📝 日記を書く
    Route::get('/diary', function () {
        $diaries = Diary::where('user_id', Auth::id())->latest()->get(); // 自分の日記だけ
        return view('diary', ['diaries' => $diaries]);
    });

    Route::post('/diary', function (Request $request) {
        $request->validate(['content' => 'required'], ['content.required' => '日記を書いてください']);

        Diary::create([
            'user_id' => Auth::id(),
            'title' => $request->title,
            'content' => $request->content,
        ]);

        return redirect('/diary')->with('message', '日記を保存しました！');
    });

    // 🪄 楽するモード：選んだものから日記を作る
    Route::post('/diary/ai', function (Request $request) {
        // ⭐ PRO の人だけ使える
        if (! Auth::user()->is_pro) {
            return response()->json(['error' => 'pro_only'], 403);
        }

        $mood     = $request->input('mood');
        $weather  = $request->input('weather');
        $who      = $request->input('who');
        $place    = $request->input('place');
        $activity = $request->input('activity');
        $memo     = $request->input('memo');

        // --- ① AI（Gemini）で作る ---
        $apiKey = env('GEMINI_API_KEY');
        $model  = env('GEMINI_MODEL', 'gemini-flash-lite-latest');

        if ($apiKey) {
            $prompt = "次の情報から、日本語の日記を書いてください。\n"
                . "気分: {$mood}\n天気: {$weather}\n誰と: {$who}\nどこで: {$place}\n何をした: {$activity}\n"
                . "メモ: " . ($memo ?: 'なし') . "\n\n"
                . "ルール: 「だ・である」調で3〜4文。短いタイトルも作る。\n"
                . '{"title": "タイトル", "content": "本文"} の JSON だけを返す。';

            try {
                $response = Http::timeout(30)
                    ->withHeaders(['x-goog-api-key' => $apiKey])
                    ->post("https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent", [
                        'contents' => [['parts' => [['text' => $prompt]]]],
                        'generationConfig' => ['responseMimeType' => 'application/json'],
                    ]);

                $text  = $response->json('candidates.0.content.parts.0.text');
                $diary = json_decode($text ?? '', true);

                if (isset($diary['title'], $diary['content'])) {
                    return ['title' => $diary['title'], 'content' => $diary['content'], 'source' => 'ai'];
                }
            } catch (\Exception $e) {
                // AI が失敗したら、下のテンプレートで作る
            }
        }

        // --- ② AI がないとき・失敗したときはテンプレートで作る ---
        $moodText = [
            '楽しい' => 'とても楽しい一日だった',
            '嬉しい' => '嬉しいことがあった一日だった',
            '普通'   => 'いつも通りの一日だった',
            '疲れた' => 'ちょっと疲れた一日だった',
            '悲しい' => '少し悲しい一日だった',
        ];

        $content = "今日は{$weather}だった。{$who}{$place}で{$activity}。" . ($moodText[$mood] ?? '一日だった') . '。';
        if ($memo) {
            $content .= preg_replace('/。+$/u', '', $memo) . '。';
        }

        return ['title' => "{$place}で{$activity}日", 'content' => $content, 'source' => 'template'];
    });

    // 🐰 キャラクター
    Route::get('/character', function () {
        // 最初の1回だけ、最初から入っているキャラを3つ作る
        if (Character::whereNull('user_id')->count() === 0) {
            Character::create(['name' => 'うさぎ', 'path' => 'images/characters/usagi.png']);
            Character::create(['name' => 'くま',   'path' => 'images/characters/kuma.png']);
            Character::create(['name' => 'ねこ',   'path' => 'images/characters/neko.png']);
        }

        // 最初からあるキャラ（user_id が空）＋ 自分が追加したキャラ
        $characters = Character::whereNull('user_id')->orWhere('user_id', Auth::id())->get();
        $selected   = Auth::user()->currentCharacter();

        return view('character', ['characters' => $characters, 'selectedId' => $selected?->id]);
    });

    // キャラを選ぶ
    Route::post('/character/{character}/select', function (Character $character) {
        // 他の人が追加したキャラは選べない
        abort_if($character->user_id && $character->user_id !== Auth::id(), 403);

        // 「自分が選んだキャラ」を users table に保存
        $user = Auth::user();
        $user->character_id = $character->id;
        $user->save();

        return redirect('/character')->with('message', $character->name . ' を選びました！');
    });

    // 新しいキャラを追加
    Route::post('/character', function (Request $request) {
        $request->validate([
            'name'  => 'required|max:20',
            'image' => 'required|mimes:png|max:5120', // PNG・5MB まで
        ], [
            'name.required'  => 'キャラの名前を入れてください',
            'name.max'       => '名前は20文字までです',
            'image.required' => '画像を選んでください',
            'image.mimes'    => 'PNG の画像を選んでください',
            'image.max'      => '画像が大きすぎます（5MB まで）',
        ]);

        // storage/app/public/characters/ に保存
        $path = $request->file('image')->store('characters', 'public');

        Character::create([
            'user_id' => Auth::id(),
            'name' => $request->name,
            'path' => 'storage/' . $path,
        ]);

        return redirect('/character')->with('message', $request->name . ' を追加しました！');
    });

        // キャラを削除（自分が追加したキャラだけ）
    Route::delete('/character/{character}', function (Character $character) {
        // 最初から入っているキャラや、他の人のキャラは消せない
        abort_if($character->user_id !== Auth::id(), 403);

        // このキャラを選んでいる人の選択を外す
        User::where('character_id', $character->id)->update(['character_id' => null]);

        // 画像ファイルも消す
        if (str_starts_with($character->path, 'storage/')) {
            Storage::disk('public')->delete(substr($character->path, strlen('storage/')));
        }

        $name = $character->name;
        $character->delete();

        return redirect('/character')->with('message', $name . ' を削除しました');
    })->name('character.destroy');

    // 📷 今日の写真
    Route::get('/photos', function () {
        $photos = Media::where('user_id', Auth::id())->whereDate('date', today())->latest()->get();
        return view('photos', ['photos' => $photos]);
    });

    // 写真を保存
    Route::post('/photos', function (Request $request) {
        $request->validate([
            'photos'   => 'required|array',
            'photos.*' => 'image|max:20480', // 1枚 20MB まで
        ], [
            'photos.required'  => '写真を選んでください',
            'photos.*.image'   => '画像ファイル（jpg・png など）を選んでください',
            'photos.*.max'     => '写真が大きすぎます（1枚 20MB まで）',
            'photos.*.uploaded' => '写真が大きすぎてアップロードできませんでした',
        ]);

        foreach ($request->file('photos') as $file) {
            // storage/app/public/photos/ に保存して、場所（path）をもらう
            $path = $file->store('photos', 'public');

            // DB に「今日の写真で、ここにある」とメモする
            Media::create([
                'user_id' => Auth::id(),
                'date' => today(),
                'path' => $path,
            ]);
        }

        return redirect('/photos')->with('message', count($request->file('photos')) . ' 枚の写真を保存しました！');
    });

    // 写真を削除
    Route::post('/photos/{media}/delete', function (Media $media) {
        abort_if($media->user_id !== Auth::id(), 403); // 他の人の写真は消せない

        Storage::disk('public')->delete($media->path); // ファイルを消す
        $media->delete();                             // DB のメモも消す

        return redirect('/photos')->with('message', '写真を削除しました');
    });

    // 🎬 動画を作る（今日の日記を探して渡す）
    Route::get('/video', function () {
        $todayDiary = Diary::where('user_id', Auth::id())->whereDate('created_at', today())->latest()->first();
        $photoCount = Media::where('user_id', Auth::id())->whereDate('date', today())->count();
        $character  = Auth::user()->currentCharacter();
        $video      = Video::where('user_id', Auth::id())->whereDate('date', today())->latest()->first();

        return view('video', [
            'todayDiary' => $todayDiary,
            'photoCount' => $photoCount,
            'character'  => $character,
            'video'      => $video,
        ]);
    });

    // 🎬 動画を作る（FFmpeg）
    Route::post('/video', function () {
        set_time_limit(300); // 動画づくりは時間がかかるので、最大 5 分まで待つ

        // ① 材料を集める
        $diary     = Diary::where('user_id', Auth::id())->whereDate('created_at', today())->latest()->first();
        $photos    = Media::where('user_id', Auth::id())->whereDate('date', today())->oldest()->take(10)->get();
        $character = Auth::user()->currentCharacter();

        if ($photos->isEmpty()) {
            return redirect('/video')->withErrors(['video' => 'まず写真を保存してください']);
        }

        // ② 日記を「。」で区切って、写真 1 枚ごとの字幕にする
        $sentences = [];
        if ($diary) {
            $sentences = preg_split('/(?<=[。！？!?])/u', $diary->content, -1, PREG_SPLIT_NO_EMPTY);
            $sentences = array_values(array_filter(array_map('trim', $sentences)));

            // 文が写真より多いときは、まとめて写真の数に合わせる
            if (count($sentences) > $photos->count()) {
                $groups    = array_chunk($sentences, (int) ceil(count($sentences) / $photos->count()));
                $sentences = array_map(fn ($group) => implode("\n", $group), $groups);
            }
        }

        // ③ FFmpeg で動画を作る
        $fileName = 'videos/' . Auth::id() . '_' . now()->format('Ymd_His') . '.mp4';

        $maker = new VideoMaker(
            env('FFMPEG_PATH', 'ffmpeg'),
            env('DIALOG_FONT', 'C:/Windows/Fonts/meiryo.ttc'),
            storage_path('app/video-work/' . Auth::id()) // 人ごとに作業フォルダを分ける
        );

        try {
            $maker->make(
                $photos->map(fn ($photo) => storage_path('app/public/' . $photo->path))->all(),
                $character ? public_path($character->path) : null,
                $sentences,
                today()->format('Y年n月j日'),
                $diary?->title ?: '今日の思い出',
                storage_path('app/public/' . $fileName),
                public_path('audio/bgm.mp3')
            );
        } catch (\Throwable $e) {
            return redirect('/video')->withErrors(['video' => '動画を作れませんでした：' . $e->getMessage()]);
        }

        // ④ DB にメモする
        Video::create(['user_id' => Auth::id(), 'date' => today(), 'path' => $fileName]);

        return redirect('/video')->with('message', '🎉 動画ができました！');
    });

        // 🎬 動画を削除
    Route::delete('/video/{video}', function (Video $video) {
        abort_if($video->user_id !== Auth::id(), 403); // 他の人の動画は消せない

        Storage::disk('public')->delete($video->path); // 動画ファイルを消す
        $video->delete();                              // DB のメモも消す

        return redirect('/video')->with('message', '動画を削除しました');
    })->name('video.destroy');

    // 📅 カレンダー（日記を書いた日のリストを渡す）
        Route::get('/calendar', function () {
        $diaries = Diary::where('user_id', Auth::id())->oldest()->get();

        // 日記を書いた日のリスト（今まで通り）
        $diaryDates = $diaries
            ->map(fn ($diary) => $diary->created_at->format('Y-m-d'))
            ->unique()
            ->values();

        // 日付ごとの日記の中身（1日に複数あっても全部入れる）
        $diaryByDate = $diaries
            ->groupBy(fn ($diary) => $diary->created_at->format('Y-m-d'))
            ->map(fn ($group) => $group->map(fn ($diary) => [
                'title'   => $diary->title ?: '（タイトルなし）',
                'content' => $diary->content,
                'time'    => $diary->created_at->format('H:i'),
            ])->values());

        return view('calendar', [
            'diaryDates'  => $diaryDates,
            'diaryByDate' => $diaryByDate,
        ]);
    });

    // ⭐ サブスクリプション
    Route::get('/subscription', function () {
        return view('subscription');
    });

    // ⭐ PRO に申し込む → Stripe のお支払い画面へ
    Route::post('/subscription/checkout', function () {
        $secret = env('STRIPE_SECRET');

        // Stripe の key がないときは、お試しでそのまま PRO にする
        if (! $secret) {
            $user = Auth::user();
            $user->is_pro = true;
            $user->save();

            return redirect('/subscription')->with('message', '⭐ PRO になりました！（お試しモード：Stripe 未設定）');
        }

        // Stripe に「お支払い画面」を作ってもらう
        $response = Http::asForm()->withToken($secret)->post('https://api.stripe.com/v1/checkout/sessions', [
            'mode'                => 'subscription',
            'client_reference_id' => Auth::id(),
            'customer_email'      => Auth::user()->email,
            'line_items'          => [[
                'quantity'   => 1,
                'price_data' => [
                    'currency'     => 'jpy',
                    'unit_amount'  => 300,                       // ¥300
                    'recurring'    => ['interval' => 'month'],   // 毎月
                    'product_data' => ['name' => 'Dialog プレミアム'],
                ],
            ]],
            'success_url' => url('/subscription/success') . '?session_id={CHECKOUT_SESSION_ID}',
            'cancel_url'  => url('/subscription'),
        ]);

        if ($response->failed()) {
            return redirect('/subscription')->withErrors(['stripe' => 'Stripe エラー：' . $response->json('error.message')]);
        }

        // Stripe のお支払い画面に移動する
        return redirect()->away($response->json('url'));
    });

    // Stripe でお支払いが終わったら、ここに戻ってくる
    Route::get('/subscription/success', function (Request $request) {
        $response = Http::withToken(env('STRIPE_SECRET'))
            ->get('https://api.stripe.com/v1/checkout/sessions/' . $request->query('session_id'));

        // 本当に払ったか、本人か を Stripe に確認する
        if ($response->json('status') === 'complete' && $response->json('client_reference_id') == Auth::id()) {
            $user = Auth::user();
            $user->is_pro = true;
            $user->stripe_subscription_id = $response->json('subscription');
            $user->save();

            return redirect('/subscription')->with('message', '🎉 ありがとうございます！PRO になりました');
        }

        return redirect('/subscription')->withErrors(['stripe' => 'お支払いが確認できませんでした']);
    });

    // PRO をやめる
    Route::post('/subscription/cancel', function () {
        $user = Auth::user();

        // Stripe のサブスクも止める
        if ($user->stripe_subscription_id && env('STRIPE_SECRET')) {
            Http::withToken(env('STRIPE_SECRET'))
                ->delete('https://api.stripe.com/v1/subscriptions/' . $user->stripe_subscription_id);
        }


        $user->is_pro = false;
        $user->stripe_subscription_id = null;
        $user->save();

        return redirect('/subscription')->with('message', 'フリープランに戻しました');
    });

    // ダッシュボード
    Route::get('/dashboard', function () {
    $mine   = Diary::where('user_id', Auth::id());
    $total  = Diary::count();
    $today  = Diary::whereDate('created_at', today())->latest()->first();
    $latest = Diary::latest()->take(3)->get();

    return view('dashboard', compact('total', 'today', 'latest'));
    })->name('dashboard');

});
