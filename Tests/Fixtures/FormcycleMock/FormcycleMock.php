<?php

declare(strict_types=1);

namespace Xima\XmFormcycle\Tests\Fixtures\FormcycleMock;

/**
 * Answers the formcycle endpoints the extension calls, without any dependency,
 * so the same responses serve DDEV/CI (index.php) and functional tests (HTTP handler).
 */
final class FormcycleMock
{
    public const CLIENT_ID = 'mock-client';

    /**
     * @param string $url requested URL without query string
     * @return array{status: int, contentType: string, body: string}
     */
    /**
     * @param array<int|string, mixed> $query
     * @return array{status: int, contentType: string, body: string}
     */
    public static function respond(string $url, array $query): array
    {
        if (preg_match('#^(.*/)plugin$#', $url, $matches) && ($query['name'] ?? '') === 'FormListJson') {
            $forms = ($query['xfc-rp-client'] ?? '') === self::CLIENT_ID ? self::forms() : [];
            foreach ($forms as &$form) {
                $form['url'] = $matches[1] . 'form/provide/' . $form['id'] . '/1';
            }
            return self::response(200, 'application/json', json_encode($forms, JSON_THROW_ON_ERROR));
        }

        if (preg_match('#/form/provide/(\d+)#', $url, $matches)) {
            $form = self::findForm((int)$matches[1]);
            if ($form === null) {
                return self::response(404, 'text/html', '');
            }
            return self::response(200, 'text/html', self::formHtml($form, $query));
        }

        return self::response(404, 'text/plain', 'Unknown formcycle mock endpoint');
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function forms(): array
    {
        return json_decode((string)file_get_contents(__DIR__ . '/forms.json'), true, 512, JSON_THROW_ON_ERROR);
    }

    /**
     * @return array<string, mixed>|null
     */
    private static function findForm(int $id): ?array
    {
        foreach (self::forms() as $form) {
            if ($form['id'] === $id) {
                return $form;
            }
        }
        return null;
    }

    /**
     * @param array<string, mixed> $form
     * @param array<int|string, mixed> $query
     */
    private static function formHtml(array $form, array $query): string
    {
        // like real formcycle forms: inline style and script, which need 'unsafe-inline' in the page policy
        return sprintf(
            '<form class="xfc-mock-form" data-form-id="%d" data-lang="%s"><h2>%s</h2><label>Name <input name="name"></label><button type="submit">Send</button></form>'
            . '<style>.xfc-mock-form { display: block; }</style>'
            . '<script>document.querySelectorAll(".xfc-mock-form").forEach((form) => { form.dataset.scriptExecuted = "1"; });'
            . 'if (window.parent !== window) { window.parent.postMessage({ url: location.href, height: 321 }, "*"); }</script>',
            $form['id'],
            htmlspecialchars((string)($query['lang'] ?? ''), ENT_QUOTES),
            htmlspecialchars($form['title'], ENT_QUOTES),
        );
    }

    /**
     * @return array{status: int, contentType: string, body: string}
     */
    private static function response(int $status, string $contentType, string $body): array
    {
        return ['status' => $status, 'contentType' => $contentType, 'body' => $body];
    }
}
