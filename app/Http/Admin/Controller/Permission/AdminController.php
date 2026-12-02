<?php
declare(strict_types=1);

namespace App\Http\Admin\Controller\Permission;

use App\Helper\Attribute\Permission;
use App\Http\Admin\AbstractController;
use App\Http\Admin\Request\AdminRequest;
use App\Http\Admin\Service\Permission\AdminService;
use App\Http\Admin\Service\Permission\RuleService;
use App\Http\Common\Result;
use Exception;
use Hyperf\Collection\Arr;
use Hyperf\Validation\Annotation\Scene;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\NotFoundExceptionInterface;

/**
 * 管理员控制器
 */
final class AdminController extends AbstractController
{
    public function __construct(
        private readonly AdminService $service,
        private readonly RuleService  $ruleService,
    ) {}

    /**
     * 列表
     *
     * @return Result
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     * @api      {get} /admin/permission/admin/index [ZeroOne API > 权限管理 > 管理员] 分页查询管理员
     * @apiName  listAdmins
     * @apiGroup ZeroOne API > 权限管理 > 管理员
     * @apiUse   AdminAuth
     * @apiParam {Number} [page] 页码，从 1 开始，默认 1
     * @apiParam {Number} [per_page] 每页记录数，默认 10
     * @apiParam {Number} [id] 管理员 ID，按 ID 筛选
     * @apiParam {String} [username] 登录账号，支持包含匹配
     * @apiParam {String} [nickname] 显示昵称，支持包含匹配
     * @apiParam {String} [mobile] 手机号码，按完整号码筛选
     * @apiParam {String} [email] 电子邮箱，按完整邮箱筛选
     * @apiParam {Number} [status] 账号状态，可选 1 正常、2 隐藏、3 禁用
     * @apiParam {Number} [group] 传入 1 时在列表中附带管理员所属的完整角色组信息
     * @apiParam {String} [order_by] 排序字段，多个字段用逗号分隔
     * @apiParam {String} [order_by_direction] 排序方向，可选 asc 或 desc，默认 desc
     * @apiSuccess {Object[]} data.list 当前页的管理员列表
     * @apiSuccess {Number} data.page 当前页码，从 1 开始
     * @apiSuccess {Number} data.per_page 每页记录数
     * @apiSuccess {Number} data.total 符合查询条件的记录总数
     */
    #[Permission('permission:admin:index')]
    public function index(): Result
    {
        return $this->success(
            $this->service->page($this->getRequestData(), $this->getCurrentPage(), $this->getPageSize())
        );
    }

    /**
     * 创建
     *
     * @param AdminRequest $request
     * @return Result
     * @api      {post} /admin/permission/admin/create [ZeroOne API > 权限管理 > 管理员] 创建管理员
     * @apiName  createAdmin
     * @apiGroup ZeroOne API > 权限管理 > 管理员
     * @apiUse   AdminAuth
     * @apiParam {Object[]} group_ids 管理员所属角色组 ID 列表，至少提交空数组
     * @apiParam {String} username 登录账号，3 至 30 位字母、数字或下划线
     * @apiParam {String} nickname 管理员显示昵称
     * @apiParam {String} mobile 手机号码，可选，须为有效中国大陆手机号
     * @apiParam {String} email 电子邮箱，可选，须为有效邮箱地址
     * @apiParam {String} password 登录密码
     * @apiParam {Number} status 账号状态，可选 1 正常或 2 隐藏
     * @apiSuccess {Object} data EmptyData
     */
    #[Scene('create')]
    #[Permission('permission:admin:create')]
    public function create(AdminRequest $request): Result
    {
        $this->service->createAdmin($request->validated());
        return $this->success();
    }

    /**
     * 详情
     *
     * @param AdminRequest $request
     * @return Result
     * @api      {get} /admin/permission/admin/detail [ZeroOne API > 权限管理 > 管理员] 查询管理员详情
     * @apiName  getAdmin
     * @apiGroup ZeroOne API > 权限管理 > 管理员
     * @apiUse   AdminAuth
     * @apiParam {Number} id 管理员 ID
     * @apiSuccess {Number} data.id 管理员 ID
     * @apiSuccess {String} data.username 登录账号
     * @apiSuccess {String} data.nickname 显示昵称
     * @apiSuccess {String} data.avatar 头像地址
     * @apiSuccess {String} data.email 电子邮箱
     * @apiSuccess {String} data.mobile 手机号码
     * @apiSuccess {Number} data.status 账号状态，1 正常，2 隐藏，3 禁用
     * @apiSuccess {String} data.login_time 最近一次登录时间，未登录时可为空
     * @apiSuccess {Object[]} data.group 管理员所属的角色组列表
     */
    #[Scene('detail')]
    public function detail(AdminRequest $request): Result
    {
        return $this->success($this->service->detail((int)$request->validated()['id']));
    }

    /**
     * 修改
     *
     * @param AdminRequest $request
     * @return Result
     * @api            {post} /admin/permission/admin/update [ZeroOne API > 权限管理 > 管理员] 更新管理员
     * @apiName        updateAdmin
     * @apiGroup       ZeroOne API > 权限管理 > 管理员
     * @apiDescription 请提交完整的 group_ids 列表。省略时服务按空列表处理角色组。password 可省略。
     * @apiUse         AdminAuth
     * @apiParam {Number} id 待修改的管理员 ID
     * @apiParam {Object[]} group_ids 管理员所属角色组 ID 列表，提交完整列表，空数组表示移除所有角色组
     * @apiParam {String} username 登录账号，3 至 30 位字母、数字或下划线
     * @apiParam {String} nickname 管理员显示昵称
     * @apiParam {String} mobile 手机号码，可选，须为有效中国大陆手机号
     * @apiParam {String} email 电子邮箱，可选，须为有效邮箱地址
     * @apiParam {String} password 登录密码，可选，省略或为空时保留原密码
     * @apiParam {Number} status 账号状态，可选 1 正常或 2 隐藏
     * @apiSuccess {Object} data EmptyData
     */
    #[Scene('update')]
    #[Permission('permission:admin:update')]
    public function update(AdminRequest $request): Result
    {
        $this->service->modify($request->validated());
        return $this->success();
    }

    /**
     * 删除
     *
     * @param AdminRequest $request
     * @return Result
     * @throws Exception
     * @api      {post} /admin/permission/admin/delete [ZeroOne API > 权限管理 > 管理员] 删除管理员
     * @apiName  deleteAdmin
     * @apiGroup ZeroOne API > 权限管理 > 管理员
     * @apiUse   AdminAuth
     * @apiParam {Number} id 待删除的管理员 ID
     * @apiSuccess {Object} data EmptyData
     */
    #[Scene('delete')]
    #[Permission('permission:admin:delete')]
    public function delete(AdminRequest $request): Result
    {
        $this->service->deleteById($request->validated()['id']);
        return $this->success();
    }

    /**
     * 获取当前用户信息
     *
     * @return Result
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     * @api      {get} /admin/current_user/info [ZeroOne API > 当前用户] 获取当前管理员资料
     * @apiName  getCurrentUser
     * @apiGroup ZeroOne API > 当前用户
     * @apiUse   AdminAuth
     * @apiSuccess {Number} data.id 管理员 ID
     * @apiSuccess {String} data.username 登录账号
     * @apiSuccess {String} data.nickname 显示昵称
     * @apiSuccess {String} data.avatar 头像地址
     * @apiSuccess {String} data.status 账号状态字符串，1 正常，2 隐藏，3 禁用
     * @apiSuccess {Number} data.loginFailure 已记录的登录失败次数
     * @apiSuccess {String} data.loginTime 最近一次登录时间
     * @apiSuccess {Number} data.isSuperAdmin 超级管理员标记，1 是，2 否
     * @apiSuccess {String} data.code 角色标识，例如 SuperAdmin
     * @apiSuccess {Object[]} data.permissions 当前账号拥有的权限标识列表
     */
    public function getCurrentUser(): Result
    {
        return $this->success($this->service->getCurrentUser($this->getUserToken()) ?? []);
    }

    /**
     * 获取当前用户权限
     *
     * @return Result
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     * @api      {get} /admin/current_user/permissions [ZeroOne API > 当前用户] 获取当前管理员菜单路由
     * @apiName  getCurrentUserPermissions
     * @apiGroup ZeroOne API > 当前用户
     * @apiUse   AdminAuth
     * @apiSuccess {Object} data MenuRoutes
     */
    public function getCurrentUserRoutes(): Result
    {
        // 当前用户信息
        $currentUser = $this->service->getCurrentUser($this->getUserToken());
        if (!$currentUser) {
            return $this->success();
        }
        // 当前管理员拥有的权限
        $condition = [];
        // 非超管需要过滤权限
        if (!$currentUser->isSuperAdmin()) {
            $currentUserMenus = $this->service->getAdminMenuIds($currentUser->id);
            Arr::set($condition, 'ids', $currentUserMenus);
        }
        return $this->success($this->ruleService->getCurrentUserRoutes($condition));
    }
}
