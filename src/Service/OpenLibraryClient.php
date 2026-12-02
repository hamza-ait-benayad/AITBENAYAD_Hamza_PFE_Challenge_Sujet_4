<?php

declare(strict_types=1);

namespace App\Service;

use Symfony\Contracts\Cache\CacheInterface;
use Symfony\Contracts\Cache\ItemInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

final class OpenLibraryClient
{
    public function __construct(private readonly HttpClientInterface $http, private readonly CacheInterface $cache)
    {
    }

    public static function normalizeIsbn(string $value): ?string
    {
        $isbn = strtoupper(str_replace([' ', '-'], '', $value));
        if (preg_match('/^[0-9]{9}[0-9X]$/D', $isbn) === 1) {
            $sum = 0;
            for ($i = 0; $i < 10; ++$i) {
                $sum += (10 - $i) * ($isbn[$i] === 'X' ? 10 : (int) $isbn[$i]);
            }
            if ($sum % 11 !== 0) {
                return null;
            }
            $isbn = '978'.substr($isbn, 0, 9);
        } elseif (preg_match('/^97[89][0-9]{10}$/D', $isbn) !== 1) {
            return null;
        }

        $sum = 0;
        for ($i = 0; $i < 12; ++$i) {
            $sum += (int) $isbn[$i] * ($i % 2 === 0 ? 1 : 3);
        }
        $check = (string) ((10 - $sum % 10) % 10);

        return strlen($isbn) === 12 || $isbn[12] === $check ? substr($isbn, 0, 12).$check : null;
    }

    /** @param list<string> $isbns */
    public function lookup(array $isbns): array
    {
        sort($isbns);
        $key = 'open_library_'.hash('sha256', implode(',', $isbns));

        return $this->cache->get($key, function (ItemInterface $item) use ($isbns): array {
            $item->expiresAfter(3600);
            $books = $this->http->request('GET', 'https://openlibrary.org/api/books', [
                'query' => [
                    'bibkeys' => implode(',', array_map(static fn (string $isbn): string => 'ISBN:'.$isbn, $isbns)),
                    'jscmd' => 'data',
                    'format' => 'json',
                ],
                'headers' => ['User-Agent' => 'Mediatheque-PFE'],
                'timeout' => 5,
                'max_duration' => 8,
                'max_redirects' => 0,
            ])->toArray();
            $notices = [];
            foreach ($isbns as $isbn) {
                $book = $books['ISBN:'.$isbn] ?? null;
                $date = $book['publish_date'] ?? null;
                $cover = $book['cover']['medium'] ?? null;
                $authors = [];
                foreach ((array) ($book['authors'] ?? []) as $author) {
                    if (is_string($author['name'] ?? null) && trim($author['name']) !== '') {
                        $authors[] = trim($author['name']);
                    }
                }
                $notices[$isbn] = [
                    'found' => is_array($book),
                    'title' => is_string($book['title'] ?? null) ? trim($book['title']) : '',
                    'publisher' => is_string($book['publishers'][0]['name'] ?? null) ? trim($book['publishers'][0]['name']) : '',
                    'year' => is_string($date) && preg_match('/\b([1-9][0-9]{3})\b/', $date, $match) === 1 ? $match[1] : '',
                    'authors' => implode("\n", array_unique($authors)),
                    'cover' => is_string($cover) && preg_match('~^https?://covers\.openlibrary\.org/b/id/[0-9]+-M\.jpg$~D', $cover) === 1
                        ? 'https://'.substr($cover, strpos($cover, '://') + 3)
                        : null,
                ];
            }

            return $notices;
        });
    }
}
