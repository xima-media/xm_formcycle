<?php

declare(strict_types=1);

namespace Xima\XmFormcycle\Dto;

/**
 * A formcycle form, as listed by the formcycle server or imported into tx_xmformcycle_domain_model_form.
 * Optional values are null if the source doesn't contain them, so an import keeps the stored value.
 */
final readonly class Form
{
    public function __construct(
        public int $id,
        public string $title,
        public ?string $thumbnail = null,
        public ?string $url = null,
        public int|string $group = 0,
        public ?int $formId = null,
        public ?string $clientName = null,
        public ?string $changeDate = null,
        public ?string $fcDate = null,
        public ?bool $online = null,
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
            thumbnail: is_string($data['thumbnail'] ?? null) ? $data['thumbnail'] : null,
            url: is_string($data['url'] ?? null) ? $data['url'] : null,
            group: is_int($group) || is_string($group) ? $group : 0,
            formId: is_numeric($data['form_id'] ?? null) ? (int)$data['form_id'] : null,
            clientName: is_scalar($data['client_name'] ?? null) ? (string)$data['client_name'] : null,
            changeDate: is_scalar($data['change_date'] ?? null) ? (string)$data['change_date'] : null,
            fcDate: is_scalar($data['fc_date'] ?? null) ? (string)$data['fc_date'] : null,
            online: isset($data['online']) ? (bool)$data['online'] : null,
        );
    }

    /**
     * @return array<string, int|string> columns of tx_xmformcycle_domain_model_form, without the missing optional values
     */
    public function toRecord(): array
    {
        return array_filter([
            'id' => $this->id,
            'form_id' => $this->formId,
            'client_name' => $this->clientName,
            'title' => $this->title,
            'thumbnail' => $this->thumbnail,
            'url' => $this->url,
            'change_date' => $this->changeDate,
            'fc_date' => $this->fcDate,
            'online' => $this->online === null ? null : (int)$this->online,
        ], static fn (int|string|null $value): bool => $value !== null);
    }
}
