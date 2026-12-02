<?php
declare(strict_types=1);

namespace App\Http\Admin\Controller;

use App\Http\Admin\AbstractController;
use App\Http\Admin\Request\AdminRequest;
use App\Http\Admin\Service\LoginService;
use App\Http\Common\Result;
use Hyperf\Validation\Annotation\Scene;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\NotFoundExceptionInterface;

/**
 * 登录控制器
 */
final class LoginController extends AbstractController
{
    public function __construct(
        private readonly LoginService $loginService,
    ) {}

    /**
     * 获取图形验证码
     *
     * @return Result
     * @api      {get} /admin/login/captcha [ZeroOne API > 认证] 获取登录验证码图片
     * @apiName  getLoginCaptcha
     * @apiGroup ZeroOne API > 认证
     * @apiUse   PublicAuth
     * @apiSuccess {String} data.key 验证码标识，登录时作为 captcha_key 传回
     * @apiSuccess {String} data.image data:image/png;base64 格式的验证码图片
     */
    public function captcha(): Result
    {
        return $this->success($this->loginService->captcha());
    }

    /**
     * 登录
     *
     * @param AdminRequest $request
     * @return Result
     * @api      {post} /admin/login [ZeroOne API > 认证] 管理员登录
     * @apiName  login
     * @apiGroup ZeroOne API > 认证
     * @apiUse   PublicAuth
     * @apiParam {String} username 管理员登录账号
     * @apiParam {String} password 管理员登录密码
     * @apiParam {String} captcha 用户提交的图形验证码文本
     * @apiParam {String} captcha_key 获取验证码时返回的验证码标识 data.key
     * @apiSuccess {String} data.access_token 用于 X-Access-Token 请求头
     * @apiSuccess {String} data.refresh_token 用于刷新会话
     */
    #[Scene('login')]
    public function login(AdminRequest $request): Result
    {
        return $this->success($this->loginService->login($request->validated(), $request->getClientIp()));
    }

    /**
     * 登出
     *
     * @param AdminRequest $request
     * @return Result
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     * @api      {post} /admin/current_user/logout [ZeroOne API > 认证] 管理员登出并撤销会话
     * @apiName  logout
     * @apiGroup ZeroOne API > 认证
     * @apiUse   AdminAuth
     * @apiSuccess {Object} data EmptyData
     */
    #[Scene('logout')]
    public function logout(AdminRequest $request): Result
    {
        $this->loginService->logout($this->getUserToken(), $request->getClientIp());
        return $this->success();
    }

    /**
     * 刷新令牌
     *
     * @param AdminRequest $request
     * @return Result
     * @api            {post} /admin/current_user/refresh_token [ZeroOne API > 认证] 刷新管理员访问令牌
     * @apiName        refreshToken
     * @apiGroup       ZeroOne API > 认证
     * @apiDescription 同时在 X-Access-Token 请求头中提交当前访问令牌。
     * @apiUse         AdminAuth
     * @apiParam {String} refresh_token 登录或上次刷新时返回的刷新令牌
     * @apiSuccess {String} data.access_token 用于 X-Access-Token 请求头
     * @apiSuccess {String} data.refresh_token 用于刷新会话
     */
    #[Scene('refresh')]
    public function refresh(AdminRequest $request): Result
    {
        $refreshToken = $request->validated()['refresh_token'];
        return $this->success($this->loginService->refresh($refreshToken, $request->getClientIp()));
    }
}
