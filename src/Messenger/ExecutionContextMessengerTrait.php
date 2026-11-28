<?php

namespace Beerfranz\ExecutionContext\Messenger;

use Beerfranz\ExecutionContext\Messenger\Message;
use Beerfranz\ExecutionContext\Messenger\MessageInterface;
use Symfony\Component\Messenger\Event\WorkerMessageReceivedEvent;

trait ExecutionContextMessengerTrait
{
	protected ?MessageInterface $currentMessage = null;


	public function getCurrentMessage(): ?MessageInterface
    {
        return $this->currentMessage;
    }

    public function setCurrentMessage(?MessageInterface $currentMessage): self
    {
        $this->currentMessage = $currentMessage;
        return $this;
    }

    public function newMessage(?string $messageClass = null, ?string $messageId = null): MessageInterface
    {
        if ($messageClass)
            $message = new $messageClass($messageId);
        else
            $message = new Message($messageId);

        if (!$message instanceof MessageInterface) {
        	throw new \InvalidArgumentException('Only message implementing Beerfranz\ExecutionContext\Messenger\MessageInterface can be generated.');
        }
        
        if ($this->currentMessage !== null) {
            $message->setParent($this->currentMessage);
            return $message;
        }
        $message->setUserId($this->user?->getUserIdentifier());
        $message->setTenantId($this->tenantId);
        return $message;
    }

    public function initFromEvent(WorkerMessageReceivedEvent $event): void
    {

        $envelope = $event->getEnvelope();
        $message = $envelope->getMessage();
        if ($message instanceof MessageInterface)
        {
            $userId = $message->getUserId();

            $this->init(
                self::MESSENGER,
                $this->resolveUserId($userId, self::MESSENGER),
                $message->isDrunRun(),
            );
            $this->setCurrentMessage($message);
        } else {
            $this->init(
                self::MESSENGER,
                $this->resolveUserId(null, self::MESSENGER),
                false,
            );
            $this->setCurrentMessage(null);
        }
    }

    protected function messengerReset(): void
    {
        $this->setCurrentMessage(null);
    }
}
