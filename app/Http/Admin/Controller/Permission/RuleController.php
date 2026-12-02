<?php
declare(strict_types=1);

namespace App\Http\Admin\Controller\Permission;

use App\Helper\Attribute\Permission;
use App\Http\Admin\AbstractController;
use App\Http\Admin\Request\RuleRequest;
use App\Http\Admin\Service\Permission\RuleService;
use App\Http\Common\Result;
use Exception;
use Hyperf\Validation\Annotation\Scene;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\NotFoundExceptionInterface;

/**
 * 权限 - 规则
 */
final class RuleController extends AbstractController
{
    public function __construct(
        private readonly RuleService $service,
    ) {}

    /**
     * 列表
     *
     * @return Result
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     * @api      {get} /admin/permission/rule/index [ZeroOne API > 权限管理 > 菜单规则] 查询权限菜单树
     * @apiName  listRules
     * @apiGroup ZeroOne API > 权限管理 > 菜单规则
     * @apiUse   AdminAuth
     * @apiParam {Number} [id] 按权限规则 ID 筛选
     * @apiParam {Number} [status] 规则状态，可选 1 正常或 2 隐藏
     * @apiParam {String} [order_by_direction] 排序方向，可选 asc 或 desc，默认 desc
     * @apiSuccess {Object} data Rules
     */
    #[Permission('permission:rule:index')]
    public function index(): Result
    {
        return $this->success($this->service->getList($this->getRequestData()));
    }

    /**
     * 详情
     *
     * @param RuleRequest $request
     * @return Result
     * @api      {get} /admin/permission/rule/detail [ZeroOne API > 权限管理 > 菜单规则] 查询权限规则详情
     * @apiName  getRule
     * @apiGroup ZeroOne API > 权限管理 > 菜单规则
     * @apiUse   AdminAuth
     * @apiParam {Number} id 权限规则 ID
     * @apiSuccess {Number} data.id 菜单规则 ID
     * @apiSuccess {Number} data.pid 父级规则 ID，0 表示顶级
     * @apiSuccess {Number} data.type 规则类型，1 目录，2 菜单，3 权限
     * @apiSuccess {String} data.name 目录、菜单或权限规则的名称
     * @apiSuccess {String} data.route_name 前端路由名称
     * @apiSuccess {String} data.route_path 前端路由路径
     * @apiSuccess {String} data.component 前端页面组件标识或路径
     * @apiSuccess {String} data.redirect 路由重定向目标
     * @apiSuccess {String} data.icon 菜单图标标识
     * @apiSuccess {String} data.perm 权限标识，例如 permission:admin:index
     * @apiSuccess {Number} data.always_show 目录只有一个子路由时是否仍显示目录，1 是，2 否
     * @apiSuccess {Number} data.keep_alive 是否缓存菜单对应的页面，1 是，2 否
     * @apiSuccess {Number} data.weight 规则排序权重
     * @apiSuccess {Number} data.status 规则状态，1 正常，2 隐藏，3 禁用
     * @apiSuccess {Object[]} data.children 下级目录、菜单或权限规则列表
     */
    #[Scene('detail')]
    public function detail(RuleRequest $request): Result
    {
        return $this->success($this->service->findById($request->validated()['id']));
    }

    /**
     * 创建
     *
     * @param RuleRequest $request
     * @return Result
     * @api            {post} /admin/permission/rule/create [ZeroOne API > 权限管理 > 菜单规则] 创建目录、菜单或权限规则
     * @apiName        createRule
     * @apiGroup       ZeroOne API > 权限管理 > 菜单规则
     * @apiDescription 目录需要 route_path 和 icon，菜单还需要 route_name 与 component，权限规则需要 perm。
     * @apiUse         AdminAuth
     * @apiParam {Number} id 新建时可不传，修改时填写待修改的权限规则 ID
     * @apiParam {Number} pid 父级规则 ID，顶级规则使用 0
     * @apiParam {Number} type 规则类型，1 目录、2 菜单、3 权限
     * @apiParam {String} name 目录、菜单或权限规则名称，最多 100 个字符
     * @apiParam {String} route_name 前端路由名称，菜单类型必填
     * @apiParam {String} route_path 前端路由路径，目录和菜单类型必填
     * @apiParam {String} component 前端页面组件标识或路径，菜单类型必填
     * @apiParam {String} icon 菜单图标标识，目录和菜单类型必填
     * @apiParam {String} perm 权限标识，权限类型必填，例如 permission:admin:index
     * @apiParam {String} redirect 目录的重定向目标，可选
     * @apiParam {String} remark 规则备注，可选
     * @apiParam {Number} weight 规则排序权重，数值越大越靠前
     * @apiParam {Number} status 规则状态，可选 1 正常或 2 隐藏
     * @apiParam {Number} always_show 是否始终显示目录，可选 1 是、2 否，权限类型不适用
     * @apiParam {Number} keep_alive 是否缓存菜单页面，可选 1 是、2 否，仅菜单类型适用
     * @apiSuccess {Object} data EmptyData
     */
    #[Scene('create')]
    #[Permission('permission:rule:create')]
    public function create(RuleRequest $request): Result
    {
        $this->service->create($request->validated());
        return $this->success();
    }

    /**
     * 修改
     *
     * @param RuleRequest $request
     * @return Result
     * @api            {post} /admin/permission/rule/update [ZeroOne API > 权限管理 > 菜单规则] 更新权限规则
     * @apiName        updateRule
     * @apiGroup       ZeroOne API > 权限管理 > 菜单规则
     * @apiDescription 目录需要 route_path 和 icon。菜单还需要 route_name 与 component。权限规则需要 perm。
     * @apiUse         AdminAuth
     * @apiParam {Number} id 待修改的权限规则 ID
     * @apiParam {Number} id 待修改的权限规则 ID
     * @apiParam {Number} pid 父级规则 ID，顶级规则使用 0
     * @apiParam {Number} type 规则类型，1 目录、2 菜单、3 权限
     * @apiParam {String} name 目录、菜单或权限规则名称，最多 100 个字符
     * @apiParam {String} route_name 前端路由名称，菜单类型必填
     * @apiParam {String} route_path 前端路由路径，目录和菜单类型必填
     * @apiParam {String} component 前端页面组件标识或路径，菜单类型必填
     * @apiParam {String} icon 菜单图标标识，目录和菜单类型必填
     * @apiParam {String} perm 权限标识，权限类型必填，例如 permission:admin:index
     * @apiParam {String} redirect 目录的重定向目标，可选
     * @apiParam {String} remark 规则备注，可选
     * @apiParam {Number} weight 规则排序权重，数值越大越靠前
     * @apiParam {Number} status 规则状态，可选 1 正常或 2 隐藏
     * @apiParam {Number} always_show 是否始终显示目录，可选 1 是、2 否，权限类型不适用
     * @apiParam {Number} keep_alive 是否缓存菜单页面，可选 1 是、2 否，仅菜单类型适用
     * @apiSuccess {Object} data EmptyData
     */
    #[Scene('update')]
    #[Permission('permission:rule:update')]
    public function update(RuleRequest $request): Result
    {
        $params = $request->validated();
        $this->service->updateById($params['id'], $params);
        return $this->success();
    }

    /**
     * 删除
     *
     * @param RuleRequest $request
     * @return Result
     * @throws Exception
     * @api      {post} /admin/permission/rule/delete [ZeroOne API > 权限管理 > 菜单规则] 删除权限规则
     * @apiName  deleteRule
     * @apiGroup ZeroOne API > 权限管理 > 菜单规则
     * @apiUse   AdminAuth
     * @apiParam {Number} id 待删除的权限规则 ID
     * @apiSuccess {Object} data EmptyData
     */
    #[Scene('delete')]
    #[Permission('permission:rule:delete')]
    public function delete(RuleRequest $request): Result
    {
        $this->service->deleteById($request->validated()['id']);
        return $this->success();
    }

    /**
     * 获取权限规则下拉选项
     *
     * @return Result
     * @api      {get} /admin/permission/rule/option [ZeroOne API > 权限管理 > 菜单规则] 获取权限规则选项
     * @apiName  getRuleOptions
     * @apiGroup ZeroOne API > 权限管理 > 菜单规则
     * @apiUse   AdminAuth
     * @apiSuccess {Object} data Options
     */
    public function option(): Result
    {
        return $this->success($this->service->option());
    }
}
