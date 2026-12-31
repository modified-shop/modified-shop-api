<?php

/**
 * /includes/external/api/v1/Service/Customer/UpdateCustomerPassword.php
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
    path: '/api/v1/customers/{Id}/password',
    tags: ['Customer'],
    summary: 'Set a customer password',
    description: 'Set a new password for the customer with the given Id. The shop stores it hashed and all '
        . 'refresh tokens of the account are revoked. If an error is returned, the old password is still '
        . 'valid. Not available for admin accounts and for accounts '
        . 'with API access; change their password in the shop.',
    operationId: 'UpdateCustomerPassword',
    parameters: [
        new OA\Parameter(
            name: 'Id',
            in: 'path',
            required: true,
            schema: new OA\Schema(
                type: 'integer',
            ),
            description: 'customer Id'
        )
    ],
    requestBody: new OA\RequestBody(
        required: true,
        content: new OA\MediaType(
            mediaType: 'application/json',
            schema: new OA\Schema(
                type: 'object',
                required: ['customers_password'],
                properties: [
                    new OA\Property(
                        property: 'customers_password',
                        type: 'string',
                        description: 'The new password in plain text, or a hash created with password_hash(). '
                            . 'A password of 32 hexadecimal digits is rejected, as it looks like an MD5 hash.'
                    )
                ]
            )
        )
    ),
    responses: [
        new OA\Response(
            response: 200,
            description: 'customer data',
        ),
        new OA\Response(
            response: 400,
            description: 'password missing or not allowed'
        ),
        new OA\Response(
            response: 403,
            description: 'admin account or account with API access'
        ),
        new OA\Response(
            response: 404,
            description: 'customer not found'
        )
    ],
    security: [
        ['modified_auth' => []]
    ]
)]

final class UpdateCustomerPassword extends BaseService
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

        $customerId = (int)$args['id'];
        $data = (array)$request->getParsedBody();

        $result = $this->customerAction->UpdateCustomerPassword($customerId, $data);

        if (isset($result['errormessage'])) {
            return $this->responder->withJson($response, $result['errormessage'])->withStatus($result['code']);
        }
        return $this->responder->withJson($response, $result);
    }
}
