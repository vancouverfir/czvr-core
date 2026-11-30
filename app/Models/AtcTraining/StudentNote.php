<?php

namespace App\Models\AtcTraining;

use App\Models\Users\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StudentNote extends Model
{
    protected $fillable = [
        'student_id', 'author_cid', 'title', 'content', 'created_at',
    ];

    public function safeContent(): \Illuminate\Support\HtmlString
    {
        $document = new \DOMDocument;
        $previous = libxml_use_internal_errors(true);
        try {
            $document->loadHTML('<?xml encoding="UTF-8"><body>'.($this->content ?? '').'</body>', LIBXML_NONET);
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previous);
        }

        return new \Illuminate\Support\HtmlString(self::renderSafeNode($document->getElementsByTagName('body')->item(0)));
    }

    private static function renderSafeNode(?\DOMNode $node): string
    {
        if ($node instanceof \DOMText) {
            return e($node->nodeValue);
        }

        if (! $node instanceof \DOMElement || in_array(strtolower($node->tagName), ['script', 'style', 'template'], true)) {
            return '';
        }

        $html = '';
        foreach ($node->childNodes as $child) {
            $html .= self::renderSafeNode($child);
        }

        // Rebuild formatting using fixed tags with no user-controlled attributes.
        $tag = strtolower($node->tagName);

        return match ($tag) {
            'br' => '<br>',
            'p', 'div', 'b', 'strong', 'i', 'em', 'u', 's', 'ul', 'ol', 'li', 'blockquote', 'pre', 'code' => '<'.$tag.'>'.$html.'</'.$tag.'>',
            default => $html,
        };
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_cid');
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }
}
