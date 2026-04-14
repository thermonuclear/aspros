<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ApiDocumentationTest extends TestCase
{
    use RefreshDatabase;

    public function test_openapi_json_is_served(): void
    {
        $response = $this->get('/docs/openapi.json');

        $response->assertOk();
        $response->assertHeader('Content-Type', 'application/json');

        $spec = json_decode(file_get_contents(base_path('docs/openapi.json')), true);
        $this->assertArrayHasKey('openapi', $spec);
        $this->assertArrayHasKey('info', $spec);
        $this->assertArrayHasKey('title', $spec['info']);
        $this->assertArrayHasKey('version', $spec['info']);
        $this->assertArrayHasKey('servers', $spec);
        $this->assertArrayHasKey('tags', $spec);
        $this->assertArrayHasKey('paths', $spec);
        $this->assertArrayHasKey('components', $spec);
        $this->assertArrayHasKey('schemas', $spec['components']);
    }

    public function test_all_api_routes_are_documented(): void
    {
        $spec = json_decode(file_get_contents(base_path('docs/openapi.json')), true);
        $documentedPaths = array_keys($spec['paths']);

        $expectedPaths = [
            '/products',
            '/orders',
            '/orders/{orderId}',
            '/orders/{orderId}/status',
        ];

        foreach ($expectedPaths as $path) {
            $this->assertContains($path, $documentedPaths, "Path {$path} is not documented in OpenAPI spec");
        }
    }

    public function test_required_schemas_exist(): void
    {
        $spec = json_decode(file_get_contents(base_path('docs/openapi.json')), true);
        $schemas = array_keys($spec['components']['schemas']);

        $required = [
            'Product',
            'Customer',
            'Order',
            'OrderItem',
            'OrderItemInput',
            'Error',
            'ValidationError',
        ];

        foreach ($required as $schema) {
            $this->assertContains($schema, $schemas, "Schema {$schema} is missing from OpenAPI spec");
        }
    }

    public function test_openapi_spec_has_correct_info(): void
    {
        $spec = json_decode(file_get_contents(base_path('docs/openapi.json')), true);

        $this->assertEquals('Aspros Order Management API', $spec['info']['title']);
        $this->assertEquals('1.0.0', $spec['info']['version']);
    }

    public function test_openapi_spec_has_correct_server(): void
    {
        $spec = json_decode(file_get_contents(base_path('docs/openapi.json')), true);

        $this->assertNotEmpty($spec['servers']);
        $this->assertEquals('http://localhost:8080/api/v1', $spec['servers'][0]['url']);
    }

    public function test_post_orders_has_request_body(): void
    {
        $spec = json_decode(file_get_contents(base_path('docs/openapi.json')), true);
        $postBody = $spec['paths']['/orders']['post']['requestBody'] ?? null;

        $this->assertNotNull($postBody, 'POST /orders should have a requestBody');
        $this->assertTrue($postBody['required'], 'POST /orders requestBody should be required');
    }

    public function test_status_enum_is_documented(): void
    {
        $spec = json_decode(file_get_contents(base_path('docs/openapi.json')), true);
        $statusSchema = $spec['components']['schemas']['Order']['properties']['status'] ?? null;

        $this->assertNotNull($statusSchema, 'Order.status schema should exist');
        $this->assertEquals(
            ['new', 'confirmed', 'processing', 'shipped', 'completed', 'cancelled'],
            $statusSchema['enum'] ?? []
        );
    }

    public function test_swagger_ui_page_loads(): void
    {
        $response = $this->get('/docs');

        $response->assertOk()
            ->assertSee('swagger-ui')
            ->assertSee('/docs/openapi.json');
    }

    public function test_openapi_spec_is_valid(): void
    {
        $output = [];
        $returnCode = 0;
        exec(
            'npx --prefix '.base_path().' @apidevtools/swagger-cli validate '.base_path('docs/openapi.json').' 2>&1',
            $output,
            $returnCode
        );
        $this->assertEquals(0, $returnCode, 'OpenAPI spec validation failed: '.implode("\n", $output));
    }
}
