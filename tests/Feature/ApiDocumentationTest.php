<?php

test('generated API documentation defines bearer authentication', function () {
    app()->detectEnvironment(fn () => 'local');

    $response = $this->getJson('/docs/api.json');

    $response->assertOk();

    $document = $response->json();

    expect($document['components']['securitySchemes']['sanctum'] ?? null)
        ->toMatchArray([
            'type' => 'http',
            'scheme' => 'bearer',
        ]);

    expect($document['components']['securitySchemes']['sanctum']['description'] ?? null)
        ->toContain(
            'data.token',
            'Authorization: Bearer <your-token>',
            'http://localhost:8000/api/auth/me',
            'fetch("http://localhost:8000/api/auth/me"',
            'Authorization: `Bearer ${token}`',
            'POST /api/auth/logout',
        );

    expect($document['security'] ?? null)
        ->toContain(['sanctum' => []]);

    expect($document['paths']['/auth/login']['post']['security'] ?? null)
        ->toBe([]);
});
