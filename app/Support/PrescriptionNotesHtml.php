<?php

namespace App\Support;

/**
 * Shows a prescription's stored text (medicine lines + doctor's notes) so mixed
 * Arabic/English reads in order: the value after "لمدة" and after "ملاحظات الطبيب:"
 * is isolated in <bdi>, otherwise "لمدة 30 days" shows as "30 لمدة days".
 * Display only: the stored text is unchanged.
 */
class PrescriptionNotesHtml
{
    public static function render(?string $text): string
    {
        $html = e((string) $text);

        // "لمدة <duration>" — up to the instructions bracket or the end of the line.
        $html = preg_replace('/(لمدة)\s+([^\[\n]+?)(\s*\[|\s*$)/mu', '$1 <bdi>$2</bdi>$3', $html);

        // "[instructions]" — its own direction, so the brackets stay around the words.
        $html = preg_replace('/\[[^\]\n]*\]/u', '<bdi>$0</bdi>', $html);

        // "ملاحظات الطبيب: <text>" — to the end of the line.
        $html = preg_replace('/(ملاحظات الطبيب:)\s*(.+)$/mu', '$1 <bdi>$2</bdi>', $html);

        return $html;
    }
}
