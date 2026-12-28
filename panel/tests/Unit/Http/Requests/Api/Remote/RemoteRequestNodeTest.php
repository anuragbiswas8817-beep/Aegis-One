<?php

declare(strict_types=1);

namespace AegisOne\Tests\Pest\Unit\Http\Requests\Api\Remote\RemoteRequestNodeTest;

use Illuminate\Http\Request;
use AegisOne\Http\Requests\Api\Remote\RemoteRequestNode;
use AegisOne\Models\Node;
use AegisOne\Tests\TestCase;
use UnexpectedValueException;

uses(TestCase::class);
test('returns the authenticated node request attribute', function () {
    $request = Request::create('/');
    $node = new Node();
    $request->attributes->set('node', $node);
    expect(RemoteRequestNode::get($request))->toBe($node);
});
test('rejects requests without an authenticated node', function () {
    $this->expectException(UnexpectedValueException::class);
    RemoteRequestNode::get(Request::create('/'));
});
