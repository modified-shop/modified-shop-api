<?php

/**
 * /includes/external/api/v1/Service/Customer/InsertUpdateCustomerStatus.php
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

#[OA\Put(
    path: '/api/v1/customers/status/{Id}',
    tags: ['Customer'],
    summary: 'Update a customer status (customer group)',
    description: 'Update an existing customer status (customer group) by given Id. Only updates the '
        . 'customers_status row(s); does not create a new customer status, since that also requires '
        . 'provisioning shop-core schema (a personal_offers table and group_permission columns on '
        . 'products/categories) which is only done via the shop backend.',
    operationId: 'UpdateCustomerStatus',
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
    requestBody: new OA\RequestBody(
        required: true,
        content: new OA\MediaType(
            mediaType: 'application/json',
            schema: new OA\Schema(
                type: 'object',
                description: 'Per-language customer status text, keyed by language code (e.g. "de", "en"). '
                    . 'Each value is an object of customers_status columns. Discover the exact columns via '
                    . 'GET /api/v1/schema/customers_status.'
            )
        )
    ),
    responses: [
        new OA\Response(
            response: 200,
            description: 'customer status data',
        ),
        new OA\Response(
            response: 403,
            description: 'customer status not found'
        )
    ],
    security: [
        ['modified_auth' => []]
    ]
)]

final class InsertUpdateCustomerStatus extends BaseService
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
        $data = (array)$request->getParsedBody();

        $result = $this->customerAction->InsertUpdateCustomerStatus($statusId, $data);

        if (isset($result['errormessage'])) {
            return $this->responder->withJson($response, $result['errormessage'])->withStatus($result['code']);
        }
        return $this->responder->withJson($response, $result);
    }
}
