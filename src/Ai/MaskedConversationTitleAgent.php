<?php

declare(strict_types=1);

namespace Ladumor\Veil\Ai;

use Laravel\Ai\Agents\ConversationTitleAgent;
use Laravel\Ai\Contracts\HasMiddleware;

/**
 * laravel/ai sends the first message of a remembered conversation to the
 * provider to generate a title, outside the agent's own middleware. This
 * replacement redacts personal data in that request.
 *
 * Bound in place of ConversationTitleAgent when laravel/ai is installed and
 * "veil.ai.mask_conversation_titles" is true.
 */
final class MaskedConversationTitleAgent extends ConversationTitleAgent implements HasMiddleware
{
    /**
     * @return list<MaskPersonalData>
     */
    public function middleware(): array
    {
        return [new MaskPersonalData(vault: 'veil:title', mode: 'redact')];
    }
}
