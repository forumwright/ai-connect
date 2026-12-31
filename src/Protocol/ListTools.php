<?php

namespace Forumwright\AiConnect\Protocol;

use Forumwright\AiConnect\Tools\Toolbox;
use Laravel\Mcp\Server\Contracts\Method;
use Laravel\Mcp\Server\ServerContext;
use Laravel\Mcp\Transport\JsonRpcRequest;
use Laravel\Mcp\Transport\JsonRpcResponse;

/** All tools on one page: Claude reads no second one. */
final class ListTools implements Method
{
    public function __construct(private readonly Toolbox $tools) {}

    public function handle(JsonRpcRequest $request, ServerContext $context): JsonRpcResponse
    {
        return JsonRpcResponse::result($request->id, ['tools' => $this->tools->list()]);
    }
}
