<?php

namespace App\Actions\Api;

use App\Http\Requests\Admin\Prospect\SmartPageContentRequest;
use App\Models\SmartLink\Prospect;
use App\Repositories\Api\ApiProposalRepository;
use App\Services\SmartLink\IntentScoreService;
use App\Services\SmartLink\SmartLinkService;
use App\Services\SmartLink\SmartPagePreviewService;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

/** Creates the proposal of an external_id, or updates its page. The link never changes. */
class PublishProposal
{
    private const DETAILS = ['business_name', 'contact_name', 'website', 'email', 'phone', 'industry'];

    public function __construct(
        private ApiProposalRepository $proposals,
        private SmartLinkService $smartLinks,
        private SmartPagePreviewService $pagePreview,
        private IntentScoreService $intentScore,
    ) {}

    /** @param  array<string, mixed>  $data  Validated by PublishProposalRequest. */
    public function handle(array $data): Prospect
    {
        $externalId = $data['external_id'];
        $details = $this->details($data);
        $content = $this->content($data);
        $html = $data['html_page'];
        $details['external_payload_hash'] = $this->hash($details, $content, $html);

        if (! $this->proposals->find($externalId)) {
            try {
                return DB::transaction(fn () => $this->create($externalId, $details, $content, $html));
            } catch (UniqueConstraintViolationException $e) {
                // The same external_id arrived twice together: the database let only the
                // first one in, so this one continues with that proposal.
                if (! $this->proposals->find($externalId)) {
                    throw $e;
                }
            }
        }

        return DB::transaction(fn () => $this->update($externalId, $details, $content, $html));
    }

    private function create(string $externalId, array $details, array $content, string $html): Prospect
    {
        $prospect = Prospect::create($details + [
            'external_id' => $externalId,
            'salesperson_id' => $this->proposals->ownerId(),
            'status' => 'new',
        ]);

        $page = $this->smartLinks->createForProspect($prospect, $this->proposals->template(), $content);
        $this->intentScore->recalculate($prospect);
        $this->pagePreview->save($page, $html, null);

        return $prospect;
    }

    private function update(string $externalId, array $details, array $content, string $html): Prospect
    {
        $prospect = $this->proposals->findForUpdate($externalId);

        abort_if($prospect->trashed(), 409, 'This proposal was deleted in the portal. Use a new external id.');

        // A repeated request must not undo what was edited in the portal since.
        if ($prospect->external_payload_hash === $details['external_payload_hash']) {
            return $prospect;
        }

        $page = $prospect->smartPage()->firstOrFail();
        $prospect->update($details);
        $page->update($content);
        $this->pagePreview->save($page, $html, $page->link_url);

        return $prospect;
    }

    private function details(array $data): array
    {
        $details = [];

        foreach ([...self::DETAILS, ...array_keys(Prospect::ADDRESS_FIELDS)] as $field) {
            $details[$field] = $data[$field] ?? null;
        }

        return $details;
    }

    private function content(array $data): array
    {
        return ['personalized_message' => $data['personalized_message'] ?? null] + SmartPageContentRequest::pageAttributes($data);
    }

    private function hash(array $details, array $content, string $html): string
    {
        return hash('sha256', json_encode(Arr::sortRecursive(['details' => $details, 'content' => $content, 'html' => hash('sha256', $html)]), JSON_THROW_ON_ERROR));
    }
}
