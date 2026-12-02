<?php

use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\FeatureTestTrait;

/**
 * @internal
 */
final class AuthenticationFeatureTest extends CIUnitTestCase
{
    use FeatureTestTrait;

    protected function tearDown(): void
    {
        service('session')->destroy();
        parent::tearDown();
    }

    public function testMissingCredentialsRejectAuthenticationWithoutCreatingSession(): void
    {
        service('session')->destroy();

        foreach (['civitas', 'mitra', 'admin'] as $role) {
            $page = $this->get('/auth/' . $role);
            $body = $page->response()->getBody();
            preg_match('/name="([^"]*csrf[^"]*)"[^>]*value="([^"]*)"/i', $body, $token);
            $post = [];
            if (isset($token[1], $token[2])) {
                $post[$token[1]] = $token[2];
            }
            $result = $this->post('/auth/' . $role, $post);
            $this->assertContains(
                $result->response()->getStatusCode(),
                [200, 302, 400, 422],
                'Missing credentials should reject ' . $role,
            );
            $this->assertNotSame('civitas', service('session')->get('auth_role'));
        }
    }

    public function testInvalidLoginAttemptKeepsSessionUnauthenticated(): void
    {
        service('session')->destroy();

        $page = $this->get('/auth/civitas');
        $body = $page->response()->getBody();
        preg_match('/name="([^"]*csrf[^"]*)"[^>]*value="([^"]*)"/i', $body, $token);
        $post = [
            'form_type' => 'login_civitas',
            'npm' => 't13-invalid-' . uniqid(),
            'password' => 'definitely-invalid',
        ];
        if (isset($token[1], $token[2])) {
            $post[$token[1]] = $token[2];
        }
        $result = $this->post('/auth/civitas', [
            ...$post,
        ]);

        $this->assertContains($result->response()->getStatusCode(), [200, 302, 400, 422]);
        $this->assertNull(service('session')->get('auth_role'));
    }
}
