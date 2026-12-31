<?php

namespace Forumwright\AiConnect\Protocol;

use Forumwright\AiConnect\Asking;
use Forumwright\AiConnect\Calls;
use Laravel\Mcp\Exceptions\JsonRpcException;
use Laravel\Mcp\Server\Contracts\Method;
use Laravel\Mcp\Server\ServerContext;
use Laravel\Mcp\Transport\JsonRpcRequest;
use Laravel\Mcp\Transport\JsonRpcResponse;

final class CallTool implements Method
{
    /** Who's asking comes from ServerController, for this one request. */
    public function __construct(private readonly Calls $calls, private readonly Asking $who) {}

    public function handle(JsonRpcRequest $request, ServerContext $context): JsonRpcResponse
    {
        $name = $request->get('name');
        $input = $request->get('arguments') ?? [];
        if (! is_string($name) || ! is_array($input) || ($input !== [] && array_is_list($input))) {
            throw new JsonRpcException('Invalid params: [name] is a text and [arguments] an object.', -32602, $request->id);
        }

        return JsonRpcResponse::result($request->id, $this->calls->make($this->who, $name, $input) ?? throw new JsonRpcException('There is no tool with this name. Read the list again (tools/list).', -32602, $request->id));
    }
}
