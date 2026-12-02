<?php
declare(strict_types=1);

namespace App\Http\Admin\Controller\Permission;

use App\Helper\Attribute\Permission;
use App\Http\Admin\AbstractController;
use App\Http\Admin\Request\GroupRequest;
use App\Http\Admin\Service\Permission\GroupService;
use App\Http\Common\Result;
use Exception;
use Hyperf\Validation\Annotation\Scene;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\NotFoundExceptionInterface;

/**
 * 权限-角色组
 */
final class GroupController extends AbstractController
{
    public function __construct(
        private readonly GroupService $service,
    ) {}

    /**
     * 角色组列表
     *
     * @return Result
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     * @api      {get} /admin/permission/group/index [ZeroOne API > 权限管理 > 角色组] 分页查询角色组
     * @apiName  listGroups
     * @apiGroup ZeroOne API > 权限管理 > 角色组
     * @apiUse   AdminAuth
     * @apiParam {Number} [page] 页码，默认 1
     * @apiParam {Number} [per_page] 每页数量，默认 10
     * @apiParam {Number} [id] 角色组 ID，按 ID 筛选
     * @apiParam {String} [name] 角色组名称，支持包含匹配
     * @apiParam {Number} [status] 角色组状态，可选 1 正常、2 隐藏、3 禁用
     * @apiParam {String} [order_by] 排序字段，多个字段用逗号分隔
     * @apiParam {String} [order_by_direction] 排序方向，可选 asc 或 desc，默认 desc
     * @apiSuccess {Object[]} data.list 当前页的角色组列表
     * @apiSuccess {Number} data.page 当前页码，从 1 开始
     * @apiSuccess {Number} data.per_page 每页记录数
     * @apiSuccess {Number} data.total 符合查询条件的记录总数
     */
    #[Permission('permission:group:index')]
    public function index(): Result
    {
        return $this->success($this->service->page($this->getRequestData(), $this->getCurrentPage(), $this->getPageSize()));
    }

    /**
     * 角色组详情
     *
     * @param GroupRequest $request
     * @return Result
     * @api      {get} /admin/permission/group/detail [ZeroOne API > 权限管理 > 角色组] 查询角色组详情
     * @apiName  getGroup
     * @apiGroup ZeroOne API > 权限管理 > 角色组
     * @apiUse   AdminAuth
     * @apiParam {Number} id 角色组 ID
     * @apiSuccess {Number} data.id 角色组 ID
     * @apiSuccess {Number} data.pid 上级角色组 ID
     * @apiSuccess {String} data.name 角色组名称
     * @apiSuccess {Number} data.status 角色组状态，1 正常，2 隐藏，3 禁用
     * @apiSuccess {Object[]} data.children 下级角色组列表
     */
    #[Scene('detail')]
    public function detail(GroupRequest $request): Result
    {
        return $this->success($this->service->findById($request->validated()['id']));
    }

    /**
     * 创建
     *
     * @param GroupRequest $request
     * @return Result
     * @api      {post} /admin/permission/group/create [ZeroOne API > 权限管理 > 角色组] 创建角色组
     * @apiName  createGroup
     * @apiGroup ZeroOne API > 权限管理 > 角色组
     * @apiUse   AdminAuth
     * @apiParam {Number} pid 上级角色组 ID，必须指向已存在的角色组
     * @apiParam {String} name 角色组名称
     * @apiParam {String} rules 已授权的菜单规则 ID，多个 ID 使用英文逗号分隔
     * @apiParam {Number} status 角色组状态，可选 1 正常或 2 隐藏
     * @apiSuccess {Object} data EmptyData
     */
    #[Scene('create')]
    #[Permission('permission:group:create')]
    public function create(GroupRequest $request): Result
    {
        $this->service->create($this->service->paramsFormat($request->validated()));
        return $this->success();
    }

    /**
     * 修改
     *
     * @param GroupRequest $request
     * @return Result
     * @api      {post} /admin/permission/group/update [ZeroOne API > 权限管理 > 角色组] 更新角色组
     * @apiName  updateGroup
     * @apiGroup ZeroOne API > 权限管理 > 角色组
     * @apiUse   AdminAuth
     * @apiParam {Number} id 待修改的角色组 ID
     * @apiParam {Number} pid 上级角色组 ID，必须指向已存在的角色组
     * @apiParam {String} name 角色组名称
     * @apiParam {String} rules 已授权的菜单规则 ID，多个 ID 使用英文逗号分隔
     * @apiParam {Number} status 角色组状态，可选 1 正常或 2 隐藏
     * @apiSuccess {Object} data EmptyData
     */
    #[Scene('update')]
    #[Permission('permission:group:update')]
    public function update(GroupRequest $request): Result
    {
        $params = $this->service->paramsFormat($request->validated());
        $this->service->updateById($params['id'], $params);
        return $this->success();
    }

    /**
     * 删除
     *
     * @param GroupRequest $request
     * @return Result
     * @throws Exception
     * @api      {post} /admin/permission/group/delete [ZeroOne API > 权限管理 > 角色组] 删除角色组
     * @apiName  deleteGroup
     * @apiGroup ZeroOne API > 权限管理 > 角色组
     * @apiUse   AdminAuth
     * @apiParam {Number} id 待删除的角色组 ID
     * @apiSuccess {Object} data EmptyData
     */
    #[Scene('delete')]
    #[Permission('permission:group:delete')]
    public function delete(GroupRequest $request): Result
    {
        $this->service->deleteById($request->validated()['id']);
        return $this->success();
    }

    /**
     * 角色组下拉列表
     *
     * @return Result
     * @api      {get} /admin/permission/group/option [ZeroOne API > 权限管理 > 角色组] 获取角色组选项
     * @apiName  getGroupOptions
     * @apiGroup ZeroOne API > 权限管理 > 角色组
     * @apiUse   AdminAuth
     * @apiSuccess {Object} data Options
     */
    public function option(): Result
    {
        return $this->success($this->service->option());
    }

    /**
     * 获取用户组菜单权限
     *
     * @param GroupRequest $request
     * @return Result
     * @api      {get} /admin/permission/group/menuIds [ZeroOne API > 权限管理 > 角色组] 获取角色组菜单权限 ID
     * @apiName  getGroupMenuIds
     * @apiGroup ZeroOne API > 权限管理 > 角色组
     * @apiUse   AdminAuth
     * @apiParam {Number} id 角色组 ID
     * @apiSuccess {Object} data MenuIds
     */
    #[Scene('getAdminMenuIds')]
    public function getGroupMenuIds(GroupRequest $request): Result
    {
        return $this->success($this->service->getGroupMenuIds((int)$request->validated()['id']));
    }
}
