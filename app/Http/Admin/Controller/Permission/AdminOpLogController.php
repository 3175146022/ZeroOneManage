<?php
declare(strict_types=1);

namespace App\Http\Admin\Controller\Permission;

use App\Helper\Attribute\Permission;
use App\Http\Admin\AbstractController;
use App\Http\Admin\Request\AdminOpLogRequest;
use App\Http\Admin\Service\Permission\AdminOpLogService;
use App\Http\Common\Result;
use Hyperf\Validation\Annotation\Scene;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\NotFoundExceptionInterface;

/**
 * 管理员操作日志
 */
final class AdminOpLogController extends AbstractController
{
    public function __construct(
        private readonly AdminOpLogService $service,
    ) {}

    /**
     * 分页查询
     *
     * @return Result
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     * @api      {get} /admin/permission/oplog/index [ZeroOne API > 权限管理 > 操作日志] 分页查询管理员操作日志
     * @apiName  listOperationLogs
     * @apiGroup ZeroOne API > 权限管理 > 操作日志
     * @apiUse   AdminAuth
     * @apiQuery {Number} [page] 页码，从 1 开始，默认 1
     * @apiQuery {Number} [per_page] 每页记录数，默认 10
     * @apiQuery {Number} [id] 按操作日志 ID 精确筛选
     * @apiQuery {String} [order_by] 排序字段，多个字段用逗号分隔
     * @apiQuery {String} [order_by_direction] 排序方向，可选 asc 或 desc，默认 desc
     * @apiSuccess {Object[]} data.list 当前页的操作日志列表
     * @apiSuccess {Number} data.page 当前页码，从 1 开始
     * @apiSuccess {Number} data.per_page 每页记录数
     * @apiSuccess {Number} data.total 符合查询条件的记录总数
     */
    #[Permission('permission:oplog:index')]
    public function index(): Result
    {
        return $this->success($this->service->page($this->getRequestData(), $this->getCurrentPage(), $this->getPageSize()));
    }

    /**
     * 详情
     *
     * @param AdminOpLogRequest $request
     * @return Result
     * @api      {get} /admin/permission/oplog/detail [ZeroOne API > 权限管理 > 操作日志] 查询管理员操作日志详情
     * @apiName  getOperationLog
     * @apiGroup ZeroOne API > 权限管理 > 操作日志
     * @apiUse   AdminAuth
     * @apiQuery {Number} id 操作日志 ID，必须大于 0
     * @apiSuccess {Number} data.id 操作日志 ID
     * @apiSuccess {String} data.username 执行操作的管理员账号
     * @apiSuccess {String} data.method HTTP 请求方法，例如 GET 或 POST
     * @apiSuccess {String} data.path 请求的 API 路径
     * @apiSuccess {String} data.title 操作名称
     * @apiSuccess {String} data.ip 发起请求的客户端 IP 地址
     * @apiSuccess {String} data.body 记录的请求内容，以字符串返回
     * @apiSuccess {String} data.user_agent 请求的 User-Agent
     * @apiSuccess {String} data.created_at 操作日志的记录时间
     */
    #[Scene('detail')]
    #[Permission('permission:oplog:detail')]
    public function detail(AdminOpLogRequest $request): Result
    {
        return $this->success($this->service->findById($request->validated()['id']));
    }
}
