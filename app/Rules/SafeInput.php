<?php

declare(strict_types=1);

namespace App\Rules;

use Closure;
use HTMLPurifier;
use HTMLPurifier_Config;
use Illuminate\Contracts\Validation\ValidationRule;

class SafeInput implements ValidationRule
{
    private HTMLPurifier $purifier;

    public function __construct(
        private bool $allowHtml = false,
        private int $maxLength = 65535,
    ) {
        $config = HTMLPurifier_Config::createDefault();
        $config->set('Core.Encoding', 'UTF-8');
        $config->set('HTML.Doctype', 'HTML 4.01 Transitional');
        $config->set('Cache.DefinitionImpl', null);

        if (! $this->allowHtml) {
            $config->set('HTML.Allowed', '');
        } else {
            // Only safe tags for editorial content
            $config->set('HTML.Allowed', 'p,b,i,u,em,strong,a[href|title],ul,ol,li,blockquote,br,h2,h3,h4,img[src|alt|width|height],table,thead,tbody,tr,th,td,div[class],span[class]');
            $config->set('URI.AllowedSchemes', ['http' => true, 'https' => true, 'mailto' => true]);
        }

        $config->set('CSS.AllowedProperties', 'font-weight,font-style,text-decoration,text-align,color,background-color,margin,padding,border');
        $config->set('AutoFormat.RemoveEmpty', true);
        $config->set('AutoFormat.RemoveEmpty.RemoveNbsp', true);
        $config->set('HTML.SafeIframe', false);
        $config->set('HTML.SafeObject', false);
        $config->set('HTML.SafeEmbed', false);

        $this->purifier = new HTMLPurifier($config);
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! \is_string($value)) {
            $fail('El campo debe ser texto.');

            return;
        }

        if (\mb_strlen($value) > $this->maxLength) {
            $fail("El campo no puede exceder {$this->maxLength} caracteres.");

            return;
        }

        // Detect common attack patterns
        $dangerousPatterns = [
            '/<script\b/i'       => 'Etiquetas script no permitidas',
            '/javascript:/i'     => 'Protocolo javascript no permitido',
            '/on\w+\s*=/i'       => 'Manejadores de eventos no permitidos',
            '/expression\s*\(/i' => 'Expresiones CSS no permitidas',
            '/vbscript:/i'       => 'VBScript no permitido',
            '/data:text\/html/i' => 'Data URI HTML no permitido',
            '/<\s*iframe/i'      => 'Iframes no permitidos',
            '/<\s*object/i'      => 'Objetos no permitidos',
            '/<\s*embed/i'       => 'Embeds no permitidos',
            '/<\s*applet/i'      => 'Applets no permitidos',
            '/<\s*meta/i'        => 'Meta tags no permitidos',
            '/<\s*link/i'        => 'Link tags no permitidos',
            '/<\s*style/i'       => 'Style tags no permitidos',
            '/@import/i'         => 'CSS import no permitido',
            '/behavior\s*:/i'    => 'CSS behavior no permitido',
            '/-moz-binding/i'    => 'Moz binding no permitido',
        ];

        foreach ($dangerousPatterns as $pattern => $message) {
            if (\preg_match($pattern, $value)) {
                \Log::channel('security')->warning('Intento XSS detectado', [
                    'attribute'     => $attribute,
                    'pattern'       => $pattern,
                    'message'       => $message,
                    'ip'            => \request()->ip(),
                    'user_id'       => \auth()->id(),
                    'user_agent'    => \request()->userAgent(),
                    'url'           => \request()->fullUrl(),
                    'value_preview' => \mb_substr($value, 0, 200),
                ]);

                $fail("Contenido no permitido detectado: {$message}.");

                return;
            }
        }

        // Sanitize if HTML is allowed
        if ($this->allowHtml) {
            $clean = $this->purifier->purify($value);

            // Log if sanitization occurred
            if ($clean !== $value) {
                \Log::channel('security')->info('HTML sanitizado', [
                    'attribute'       => $attribute,
                    'original_length' => \mb_strlen($value),
                    'cleaned_length'  => \mb_strlen($clean),
                    'ip'              => \request()->ip(),
                    'user_id'         => \auth()->id(),
                ]);

                // Replace with sanitized value
                \request()->merge([$attribute => $clean]);
            }
        }
    }
}
