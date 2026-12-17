<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

/**
 * Translates menu items, category names, footer titles, etc. that are stored in the
 * database in English, without touching the database.
 *
 * Translations live in lang/_content.{locale}.json  ("English text": "translated text").
 * Only whole text blocks are replaced (e.g. >Home<), so product names, store names and
 * brand names that are not in the file stay unchanged.
 */
class TranslateContentStrings
{
    protected static array $dictionaries = [];

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        try {
            if (! $request->isMethod('GET')
                || $response instanceof BinaryFileResponse
                || $response instanceof StreamedResponse) {
                return $response;
            }

            $type = (string) $response->headers->get('Content-Type');
            if ($type !== '' && stripos($type, 'text/html') === false) {
                return $response;
            }

            $first = strtolower((string) $request->segment(1));
            $adminPrefix = function_exists('admin_prefix') ? strtolower((string) admin_prefix()) : 'admin';
            if (in_array($first, [$adminPrefix, 'admin', 'api', 'storage', 'vendor'], true)) {
                return $response;
            }

            $dict = $this->dictionary((string) App::getLocale());
            if (! $dict) {
                return $response;
            }

            $content = $response->getContent();
            if (! is_string($content) || $content === '') {
                return $response;
            }

            $suffixFrom = $dict['all rights reserved.'] ?? null;

            $new = preg_replace_callback('/>([^<>]{1,120})</u', function ($m) use ($dict, $suffixFrom) {
                $raw = $m[1];
                $text = trim($raw);
                if ($text === '' || ! preg_match('/[A-Za-z]/', $text)) {
                    return $m[0];
                }

                $lead = substr($raw, 0, strlen($raw) - strlen(ltrim($raw)));
                $trail = substr($raw, strlen(rtrim($raw)));

                $decoded = html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');
                $base = $decoded;
                $punct = '';
                if (preg_match('/^(.*?)\s*([:,])$/us', $decoded, $p)) {
                    $base = $p[1];
                    $punct = $p[2];
                }

                $key = mb_strtolower(preg_replace('/\s+/u', ' ', $base));
                if (isset($dict[$key])) {
                    return '>'.$lead.e($dict[$key]).$punct.$trail.'<';
                }

                if ($suffixFrom && stripos($decoded, 'All Rights Reserved.') !== false) {
                    return '>'.$lead.e(str_ireplace('All Rights Reserved.', $suffixFrom, $decoded)).$trail.'<';
                }

                return $m[0];
            }, $content);

            if (is_string($new) && $new !== $content) {
                $response->setContent($new);
                $response->headers->remove('Content-Length');
            }
        } catch (Throwable $e) {
            report($e);
        }

        return $response;
    }

    protected function dictionary(string $locale): array
    {
        if ($locale === '' || str_starts_with(strtolower($locale), 'en')) {
            return [];
        }

        if (array_key_exists($locale, self::$dictionaries)) {
            return self::$dictionaries[$locale];
        }

        $dict = [];
        foreach (array_unique([$locale, strtok($locale, '_-')]) as $code) {
            $file = lang_path('_content.'.$code.'.json');
            if (is_file($file)) {
                $data = json_decode((string) file_get_contents($file), true);
                if (is_array($data)) {
                    foreach ($data as $en => $translated) {
                        if (is_string($en) && is_string($translated) && $translated !== '') {
                            $dict[mb_strtolower(trim($en))] = $translated;
                        }
                    }
                    break;
                }
            }
        }

        return self::$dictionaries[$locale] = $dict;
    }
}
