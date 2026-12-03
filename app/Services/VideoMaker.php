<?php

namespace App\Services;

use Illuminate\Support\Facades\Process;

/**
 * 写真・キャラクター・日記から、縦型のリール動画（720×1280）を作る
 *
 * 流れ：
 *   ① オープニング（日付 + キャラ）
 *   ② 写真 1 枚ずつ（写真 + 字幕 + キャラ）
 *   ③ エンディング（タイトル + キャラ）
 *   ④ 全部をつなげて 1 本の MP4 にする（BGM があれば足す）
 */
class VideoMaker
{
    private string $ffmpeg;
    private ?string $font;
    private string $workDir;

    public function __construct(string $ffmpeg, ?string $font, string $workDir)
    {
        $this->ffmpeg  = $ffmpeg;
        $this->font    = ($font && file_exists($font)) ? $font : null; // フォントがなければ字幕なし
        $this->workDir = $workDir;
    }

    public function make(array $photos, ?string $character, array $sentences, string $dateText, string $title, string $output, ?string $bgm = null): void
    {
        // 作業用フォルダを空にして作り直す
        if (is_dir($this->workDir)) {
            foreach (glob($this->workDir . '/*') as $file) {
                unlink($file);
            }
        } else {
            mkdir($this->workDir, 0777, true);
        }

        $clips = [];

        // ① オープニング（2 秒）
        $clips[] = $this->makeTitleClip('clip_00.mp4', $dateText, $character, '0xff8fab');

        // ② 写真 1 枚ずつ（1 枚 3 秒）
        foreach ($photos as $i => $photo) {
            $sentence = $sentences[$i] ?? '';
            $clips[]  = $this->makePhotoClip(sprintf('clip_%02d.mp4', $i + 1), $photo, $sentence, $character);
        }

        // ③ エンディング（2 秒）
        $clips[] = $this->makeTitleClip('clip_99.mp4', $title, $character, '0x845ef7');

        // ④ つなげる
        $list = '';
        foreach ($clips as $clip) {
            $list .= "file '{$clip}'\n";
        }
        file_put_contents($this->workDir . '/list.txt', $list);

        $this->run(['-f', 'concat', '-safe', '0', '-i', 'list.txt', '-c', 'copy', 'joined.mp4']);

        // BGM があれば足す（なければそのまま）
        if ($bgm && file_exists($bgm)) {
            $this->run([
                '-i', 'joined.mp4', '-stream_loop', '-1', '-i', $bgm,
                '-map', '0:v', '-map', '1:a', '-c:v', 'copy', '-c:a', 'aac',
                '-shortest', 'final.mp4',
            ]);
        } else {
            copy($this->workDir . '/joined.mp4', $this->workDir . '/final.mp4');
        }

        // 完成した動画を保存先にコピー
        if (! is_dir(dirname($output))) {
            mkdir(dirname($output), 0777, true);
        }
        copy($this->workDir . '/final.mp4', $output);
    }

    // 写真の場面を作る
    private function makePhotoClip(string $name, string $photo, string $sentence, ?string $character): string
    {
        $args   = ['-loop', '1', '-t', '3', '-i', $photo];
        $filter = '[0]scale=720:1280:force_original_aspect_ratio=decrease,'
                . 'pad=720:1280:(ow-iw)/2:(oh-ih)/2:color=0xfdf6f0,setsar=1[v0]';
        $last   = 'v0';

        if ($character) {
            $args[]  = '-i';
            $args[]  = $character;
            $filter .= ';[1]scale=200:-1[ch];[v0][ch]overlay=W-w-30:H-h-40[v1]';
            $last    = 'v1';
        }

        if ($sentence !== '' && $this->font) {
            $textFile = pathinfo($name, PATHINFO_FILENAME) . '.txt';
            file_put_contents($this->workDir . '/' . $textFile, $this->wrap($sentence, 14));
            $filter .= ";[{$last}]drawtext=fontfile='{$this->fontForFilter()}':textfile={$textFile}"
                    . ':fontcolor=white:fontsize=42:line_spacing=12'
                    . ':box=1:boxcolor=black@0.45:boxborderw=20'
                    . ':x=(w-text_w)/2:y=h*0.62[v2]';
            $last = 'v2';
        }

        $this->encode($args, $filter, $last, $name);

        return $name;
    }

    // オープニング・エンディングの場面を作る
    private function makeTitleClip(string $name, string $text, ?string $character, string $color): string
    {
        $args   = ['-f', 'lavfi', '-i', "color=c={$color}:s=720x1280:d=2:r=30"];
        $filter = '[0]setsar=1[v0]';
        $last   = 'v0';

        if ($character) {
            $args[]  = '-i';
            $args[]  = $character;
            $filter .= ';[1]scale=360:-1[ch];[v0][ch]overlay=(W-w)/2:H*0.48[v1]';
            $last    = 'v1';
        }

        if ($text !== '' && $this->font) {
            $textFile = pathinfo($name, PATHINFO_FILENAME) . '.txt';
            file_put_contents($this->workDir . '/' . $textFile, $this->wrap($text, 12));
            $filter .= ";[{$last}]drawtext=fontfile='{$this->fontForFilter()}':textfile={$textFile}"
                    . ':fontcolor=white:fontsize=56:line_spacing=14'
                    . ':x=(w-text_w)/2:y=h*0.25[v2]';
            $last = 'v2';
        }

        $this->encode($args, $filter, $last, $name, 2);

        return $name;
    }

    // 1 つの場面を MP4 にする
    private function encode(array $inputs, string $filter, string $last, string $name, int $seconds = 3): void
    {
        $this->run(array_merge($inputs, [
            '-filter_complex', $filter,
            '-map', "[{$last}]",
            '-t', (string) $seconds,
            '-r', '30',
            '-c:v', 'libx264', '-preset', 'veryfast',
            '-pix_fmt', 'yuv420p',
            $name,
        ]));
    }

    // FFmpeg を実行する（失敗したらエラーにする）
    private function run(array $args): void
    {
        $command = array_merge([$this->ffmpeg, '-y', '-loglevel', 'error'], $args);

        $result = Process::path($this->workDir)->timeout(300)->run($command);

        if ($result->failed()) {
            throw new \RuntimeException('FFmpeg エラー: ' . $result->errorOutput());
        }
    }

    // 長い文を、○文字ごとに改行する
    private function wrap(string $text, int $width): string
    {
        $lines = [];
        foreach (preg_split('/\R/u', $text) as $line) {
            foreach (mb_str_split($line, $width) ?: [''] as $part) {
                // 「。」「、」が行の最初に来ないように、前の行にくっつける
                while ($lines && preg_match('/^[。、！？」）]/u', $part)) {
                    $lines[count($lines) - 1] .= mb_substr($part, 0, 1);
                    $part = mb_substr($part, 1);
                }
                if ($part !== '') {
                    $lines[] = $part;
                }
            }
        }

        return implode("\n", array_slice($lines, 0, 4)); // 最大 4 行
    }

    // FFmpeg の filter の中では「:」の前に「\」が必要（例：C\:/Windows/Fonts/meiryo.ttc）
    private function fontForFilter(): string
    {
        return str_replace(['\\', ':'], ['/', '\\:'], $this->font);
    }
}
