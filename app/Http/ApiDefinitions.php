<?php

/**
 * @apiDefine AdminAuth
 * @apiHeader {String} X-Access-Token 管理员登录或刷新凭证接口返回的 access_token
 * @apiHeader {String} app_key 通过 GET /oauth/certificate 获取的 app_key
 * @apiHeader {String} signature 对请求参数排序后使用 app_secret 执行 HMAC-SHA256 得到的十六进制摘要
 * @apiHeader {Number} timestamp Unix 秒级时间戳，服务器时间偏差需在 300 秒以内
 */

/**
 * @apiDefine PublicAuth
 * @apiHeader {String} app_key 通过 GET /oauth/certificate 获取的 app_key
 * @apiHeader {String} signature 对请求参数排序后使用 app_secret 执行 HMAC-SHA256 得到的十六进制摘要
 * @apiHeader {Number} timestamp Unix 秒级时间戳，服务器时间偏差需在 300 秒以内
 */
