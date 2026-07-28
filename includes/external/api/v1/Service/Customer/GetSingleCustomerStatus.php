<?php

/**
 * /includes/external/api/v1/Service/Customer/GetSingleCustomerStatus.php
 *
 * @package   modified-shop
 * @link      https://www.modified-shop.org
 *
 * Copyright (c) modified eCommerce Shopsoftware
 *
 * Released under the GNU General Public License (GPL)
 * https://www.gnu.org/licenses/gpl-2.0.html
 */

namespace api\v1\Service\Customer;

use api\v1\Service\BaseService;
use api\v1\Action\Customer\CustomerAction;
use api\v1\Utility\Responder;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use OpenApi\Attributes as OA;

#[OA\Get(
    path: '/api/v1/customers/status/{Id}',
    tags: ['Customer'],
    summary: 'Get single customer status (customer group) data',
    description: 'Get a single customer status (customer group) by given Id, with its description in every available language',
    operationId: 'GetSingleCustomerStatus',
    parameters: [
        new OA\Parameter(
            name: 'Id',
            in: 'path',
            required: true,
            schema: new OA\Schema(
                type: 'integer',
                minimum: 0,
            ),
            description: 'customer status Id'
        )
    ],
    responses: [
        new OA\Response(
            response: 200,
            description: 'customer status data',
        ),
        new OA\Response(
            response: 403,
            description: 'no customer status found'
        )
    ],
    security: [
        ['modified_auth' => []]
    ]
)]

final class GetSingleCustomerStatus extends BaseService
{
    /**
     * @var CustomerAction
     */
    private $customerAction;

    /**
     * @var Responder
     */
    private $responder;

    /**
     * The constructor.
     *
     * @param CustomerAction $customerAction The customer reader
     * @param Responder $responder The responder
     */
    public function __construct(CustomerAction $customerAction, Responder $responder)
    {
        $this->customerAction = $customerAction;
        $this->responder = $responder;
    }

    /**
     * Invoke.
     *
     * @param ServerRequestInterface $request The request
     * @param ResponseInterface $response The response
     * @param array<mixed> $args The route arguments
     *
     * @return ResponseInterface The response
     */
    public function __invoke(
        ServerRequestInterface $request,
        ResponseInterface $response,
        array $args
    ): ResponseInterface {
        $this->CheckAccess($request, $response);

        $statusId = (int)$args['id'];

        $result = $this->customerAction->GetSingleCustomerStatus($statusId);

        if (isset($result['errormessage'])) {
            return $this->responder->withJson($response, $result['errormessage'])->withStatus($result['code']);
        }
        return $this->responder->withJson($response, $result);
    }
}
