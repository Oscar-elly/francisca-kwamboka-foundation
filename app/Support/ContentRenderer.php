<?php

namespace App\Support;

final class ContentRenderer
{
    public static function renderText(string $text): string
    {
        $blocks = preg_split('/\R{2,}/u', trim($text)) ?: [];
        $html = '';

        foreach ($blocks as $block) {
            $lines = array_values(array_filter(
                array_map('trim', preg_split('/\R/u', $block) ?: []),
                static fn (string $line): bool => $line !== '',
            ));

            if ($lines === []) {
                continue;
            }

            $heading = '';
            if (count($lines) > 1 && strlen($lines[0]) <= 80 && ! preg_match('/[.!?;:]$/u', $lines[0])) {
                $heading = array_shift($lines);
            }

            if ($heading !== '') {
                $html .= '<h2>' . self::escape($heading) . '</h2>';
            }

            $paragraph = [];
            $list = [];

            foreach ($lines as $line) {
                if (preg_match('/^[-•]\s+(.+)$/u', $line, $match)) {
                    if ($paragraph !== []) {
                        $html .= '<p>' . nl2br(self::escape(implode("\n", $paragraph)), false) . '</p>';
                        $paragraph = [];
                    }

                    $list[] = $match[1];
                    continue;
                }

                if ($list !== []) {
                    $html .= self::renderList($list);
                    $list = [];
                }

                $paragraph[] = $line;
            }

            if ($paragraph !== []) {
                $html .= '<p>' . nl2br(self::escape(implode("\n", $paragraph)), false) . '</p>';
            }

            if ($list !== []) {
                $html .= self::renderList($list);
            }
        }

        return $html;
    }

    private static function renderList(array $items): string
    {
        return '<ul>' . implode('', array_map(
            static fn (string $item): string => '<li>' . self::escape($item) . '</li>',
            $items,
        )) . '</ul>';
    }

    private static function escape(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}
