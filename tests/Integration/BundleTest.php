<?php

declare(strict_types=1);

namespace Jostkleigrewe\AlexaCoreBundle\Tests\Integration;

use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaValidator;
use Jostkleigrewe\AlexaCoreBundle\Dto\Request\AlexaRequest;
use Jostkleigrewe\AlexaCoreBundle\Dto\Request\AlexaRequestContextViewportsItem;
use Jostkleigrewe\AlexaCoreBundle\Dto\Response\AlexaResponse;
use Jostkleigrewe\AlexaCoreBundle\Enum\Dto\Response\AudioPlayerActivity;
use Jostkleigrewe\AlexaCoreBundle\Service\AlexaResponseSerializer;
use Jostkleigrewe\AlexaCoreBundle\Tests\TestKernel;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Filesystem\Filesystem;

final class BundleTest extends KernelTestCase
{
    public function testKernelBootsAndServicesAreCreatedWithoutDeprecation(): void
    {
        $deprecations = [];
        set_error_handler(static function (int $type, string $message) use (&$deprecations): bool {
            $deprecations[] = $message;

            return true;
        }, \E_DEPRECATED | \E_USER_DEPRECATED);

        try {
            // DE: Ohne Cache, damit der Container wirklich neu gebaut wird. EN: No cache, so the container is really rebuilt.
            (new Filesystem())->remove(self::createKernel()->getCacheDir());
            $container = self::bootKernel()->getContainer();

            $ids = array_filter($container->getServiceIds(), static fn (string $id): bool => str_starts_with($id, 'Jostkleigrewe\\'));
            self::assertGreaterThan(30, \count($ids));
            foreach ($ids as $id) {
                self::assertIsObject($container->get($id));
            }
        } finally {
            restore_error_handler();
        }

        self::assertSame([], $deprecations);
    }

    public function testDoctrineMappingIsValid(): void
    {
        $entityManager = self::getContainer()->get('doctrine')->getManager();
        self::assertInstanceOf(EntityManagerInterface::class, $entityManager);

        self::assertCount(7, $entityManager->getMetadataFactory()->getAllMetadata());
        self::assertSame([], (new SchemaValidator($entityManager))->validateMapping());
    }

    public function testRequestIsReadCompletely(): void
    {
        $json = (string) file_get_contents(__DIR__ . '/../Fixtures/launch-request.json');

        $request = self::getContainer()->get('serializer')->deserialize($json, AlexaRequest::class, 'json');

        self::assertInstanceOf(AlexaRequest::class, $request);
        $context = $request->getContext();
        self::assertSame('test-device', $context->getSystem()?->getDevice()->deviceId);
        self::assertSame(AudioPlayerActivity::IDLE, $context->getAudioPlayer()?->getPlayerActivity());
        self::assertSame(1280, $context->getViewport()?->pixelWidth);
        self::assertInstanceOf(AlexaRequestContextViewportsItem::class, $context->getViewports()[0] ?? null);
        self::assertSame('main', $context->getViewports()[0]->id);
        self::assertSame('test-advertising', $context->getAdvertising()?->getAdvertisingId());
        self::assertSame(['runtime' => ['maxVersion' => '1.9']], $context->getApl()?->getSupportedInterfaces());
        self::assertCount(0, self::getContainer()->get('validator')->validate($request));
    }

    public function testResponseIsWrittenWithTheNamesAlexaExpects(): void
    {
        $response = AlexaResponse::create()->addSessionAttribute('step', 'one');
        $response->response->clearCard();
        $response->response->outputSpeech?->setText('Hallo');
        $response->debug->addMessage('ok', 'state');

        $json = self::bootKernel()->getContainer()->get(AlexaResponseSerializer::class)->toJsonResponse($response)->getContent();

        self::assertJsonStringEqualsJsonString(
            '{"version":"1.0","response":{"outputSpeech":{"type":"PlainText","text":"Hallo"},"directives":[],"shouldEndSession":false},"sessionAttributes":{"step":"one"},"debug":{"info":{"state":"ok"}},"statusCode":200}',
            (string) $json,
        );
    }
}
