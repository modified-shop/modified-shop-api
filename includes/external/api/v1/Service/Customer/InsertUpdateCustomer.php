<?php

/**
 * /includes/external/api/v1/Service/Customer/InsertUpdateCustomer.php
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
    path: '/api/v1/customers/{Id}',
    tags: ['Customer'],
    summary: 'Update customer data',
    description: 'Update customer data by given Id. Only the submitted columns are written. Admin accounts '
        . 'cannot be changed and no account can be moved to the admin group. The email address of an account '
        . 'with API access can only be changed in the shop.',
    operationId: 'InsertUpdateCustomer',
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
                description: 'These columns of the customers database table, sent flat: customers_cid, '
                    . 'customers_vat_id, customers_vat_id_status, customers_warning, customers_status, '
                    . 'customers_gender, customers_firstname, customers_lastname, customers_dob, '
                    . 'customers_email_address, customers_default_address_id, customers_telephone, '
                    . 'customers_fax, customers_newsletter, member_flag, delete_user, account_type, '
                    . 'payment_unallowed, shipping_unallowed, refferers_id, customers_date_added. All other '
                    . 'columns are ignored, including those added by other modules. Use PUT '
                    . '/api/v1/customers/{Id}/password to set a password.'
            )
        )
    ),
    responses: [
        new OA\Response(
            response: 201,
            description: 'customer data',
        ),
        new OA\Response(
            response: 400,
            description: 'value not allowed'
        ),
        new OA\Response(
            response: 403,
            description: 'admin account, admin group or email address of an account with API access'
        ),
        new OA\Response(
            response: 404,
            description: 'customer not found'
        ),
        new OA\Response(
            response: 409,
            description: 'email address already in use'
        ),
        new OA\Response(
            response: 500,
            description: 'customer Id required'
        )
    ],
    security: [
        ['modified_auth' => []]
    ]
)]

final class InsertUpdateCustomer extends BaseService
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

        $customerId = ((isset($args['id'])) ? (int)$args['id'] : 0);
        $data = (array)$request->getParsedBody();

        $result = $this->customerAction->InsertUpdateCustomer($customerId, $data);

        if (isset($result['errormessage'])) {
            return $this->responder->withJson($response, $result['errormessage'])->withStatus($result['code']);
        }
        return $this->responder->withJson($response, $result)->withStatus(201);
    }
}
