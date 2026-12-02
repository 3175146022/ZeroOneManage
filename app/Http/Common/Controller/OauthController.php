<?php
declare(strict_types=1);

namespace App\Http\Common\Controller;

use App\Http\Common\Result;
use App\Http\Common\Service\OauthService;

/**
 * Oauth认证控制器
 */
final class OauthController extends AbstractController
{
    public function __construct(
        private readonly OauthService $oauthService,
    ) {}

    /**
     * 获取认证凭证
     *
     * @return Result
     * @api {get} /oauth/certificate [ZeroOne API > 认证] 签发 API 调用凭证
     * @apiName getCertificate
     * @apiGroup ZeroOne API > 认证
     * @apiSuccess {String} data.app_key 应用标识，请通过 app_key 请求头提交
     * @apiSuccess {String} data.app_secret 仅签名时使用，请妥善保管
     */
    public function certificate(): Result
    {
        return $this->success($this->oauthService->getCertificate());
    }
}
