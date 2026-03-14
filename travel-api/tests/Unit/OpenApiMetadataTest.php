<?php

namespace Tests\Unit;

use App\OpenApi\OpenApiSchemaRefs;
use App\OpenApi\OpenApiSpec;
use App\OpenApi\Schemas;
use OpenApi\Attributes\Info;
use OpenApi\Attributes\Schema;
use OpenApi\Attributes\SecurityScheme;
use OpenApi\Attributes\Server;
use OpenApi\Attributes\Tag;
use ReflectionClass;
use Tests\TestCase;

class OpenApiMetadataTest extends TestCase
{
    public function test_open_api_spec_declares_expected_attributes(): void
    {
        $reflection = new ReflectionClass(OpenApiSpec::class);
        $attributeNames = array_map(
            static fn ($attribute): string => $attribute->getName(),
            $reflection->getAttributes()
        );

        $this->assertContains(Info::class, $attributeNames);
        $this->assertContains(Server::class, $attributeNames);
        $this->assertContains(SecurityScheme::class, $attributeNames);
        $this->assertContains(Tag::class, $attributeNames);
    }

    public function test_open_api_schemas_and_refs_are_available(): void
    {
        $reflection = new ReflectionClass(Schemas::class);
        $schemaAttributes = $reflection->getAttributes(Schema::class);

        $this->assertCount(7, $schemaAttributes);
        $this->assertSame('#/components/schemas/MessageResponse', OpenApiSchemaRefs::MESSAGE_RESPONSE);
    }
}
