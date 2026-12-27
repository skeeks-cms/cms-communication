<?php
/**
 * @link https://cms.skeeks.com/
 * @copyright Copyright (c) 2010 SkeekS
 * @license https://cms.skeeks.com/license/
 */

namespace skeeks\cms\communication\send;

/**
 * Optional for a SendableInterface that does not go by every channel, or has something to say in the window "Отправить
 * клиенту". Without it the window offers all channels, as it does for proposals and bills.
 */
interface SendWindowInterface
{
    /**
     * Channel ids it may be sent by, the preferred one first: the window opens on the first channel the client has a contact
     * for. When he has none of them, the window says so and gives the text to copy.
     *
     * @return string[]
     */
    public function getSendChannels(): array;

    /** Why it cannot be sent now, shown instead of the forms; null — it can. Asked when the window opens and before sending: may take a few seconds. */
    public function getSendProblem(): ?string;

    /** A line for the employee above the forms: e.g. that it has been sent already, when and by whom. Null — nothing. */
    public function getSendNote(): ?string;

    /** The address the client will open: shown to the employee to check, and put under the text to copy when there is no channel. Empty — a personal link, made only when it is sent. */
    public function getSendCopyUrl(): string;
}
