<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Api\PublishProposal;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\PublishProposalRequest;
use App\Http\Resources\Api\V1\EngagementResource;
use App\Http\Resources\Api\V1\ProposalResource;
use App\Repositories\Api\ApiProposalRepository;

class ProposalController extends Controller
{
    /** 201 when the proposal is new, 200 when the external_id was already there. */
    public function store(PublishProposalRequest $request, PublishProposal $publish): ProposalResource
    {
        return new ProposalResource($publish->handle($request->validated()));
    }

    public function show(string $externalId, ApiProposalRepository $proposals): EngagementResource
    {
        $prospect = $proposals->find($externalId);

        abort_unless($prospect !== null, 404, 'No proposal with this external id.');

        return new EngagementResource($prospect, $proposals->engagement($prospect));
    }
}
