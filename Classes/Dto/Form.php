<?php

declare(strict_types=1);

namespace Xima\XmFormcycle\Dto;

/**
 * A formcycle form, as listed by the formcycle server or imported into tx_xmformcycle_domain_model_form
 */
final readonly class Form
{
    public function __construct(
        public int $id,
        public string $title,
        public string $thumbnail = '',
        public string $url = '',
        public int|string $group = 0,
        public int $formId = 0,
        public string $clientName = '',
        public string $changeDate = '',
        public string $fcDate = '',
        public bool $online = true,
    ) {
    }

    /**
     * @param array<string, mixed> $data entry of the FormListJson response or database row
     */
    public static function fromArray(array $data): self
    {
        if (!is_numeric($data['id'] ?? null) || !is_scalar($data['title'] ?? null)) {
            throw new \InvalidArgumentException('Form data needs a numeric "id" and a "title"', 1796470100);
        }

        $group = $data['group'] ?? 0;

        return new self(
            id: (int)$data['id'],
            title: (string)$data['title'],
            thumbnail: is_string($data['thumbnail'] ?? null) ? $data['thumbnail'] : '',
            url: is_string($data['url'] ?? null) ? $data['url'] : '',
            group: is_int($group) || is_string($group) ? $group : 0,
            formId: is_numeric($data['form_id'] ?? null) ? (int)$data['form_id'] : 0,
            clientName: is_scalar($data['client_name'] ?? null) ? (string)$data['client_name'] : '',
            changeDate: is_scalar($data['change_date'] ?? null) ? (string)$data['change_date'] : '',
            fcDate: is_scalar($data['fc_date'] ?? null) ? (string)$data['fc_date'] : '',
            online: (bool)($data['online'] ?? true),
        );
    }

    /**
     * @return array<string, int|string> columns of tx_xmformcycle_domain_model_form
     */
    public function toRecord(): array
    {
        return [
            'id' => $this->id,
            'form_id' => $this->formId,
            'client_name' => $this->clientName,
            'title' => $this->title,
            'thumbnail' => $this->thumbnail,
            'url' => $this->url,
            'change_date' => $this->changeDate,
            'fc_date' => $this->fcDate,
            'online' => (int)$this->online,
        ];
    }
}
