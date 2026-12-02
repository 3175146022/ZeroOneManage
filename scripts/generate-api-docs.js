const fs = require('node:fs');
const path = require('node:path');
const apidoc = require('apidoc');

const projectRoot = path.resolve(__dirname, '..');
const apiDataPath = path.join(projectRoot, 'docs', 'api_data.json');
const openApiPath = path.join(projectRoot, 'docs', 'openapi.json');

const result = apidoc.createDoc({
    src: [path.join(projectRoot, 'app', 'Http')],
    config: path.join(projectRoot, 'apidoc.json'),
    dest: path.dirname(apiDataPath),
    writeJson: true,
});

if (!result) {
    process.exitCode = 1;
} else {
    fs.writeFileSync(apiDataPath, JSON.stringify(result, null, 2) + '\n');
    fs.writeFileSync(openApiPath, JSON.stringify(toOpenApi(result), null, 2) + '\n');
    for (const entry of fs.readdirSync(path.dirname(apiDataPath))) {
        if (![path.basename(apiDataPath), path.basename(openApiPath), 'assets'].includes(entry)) {
            fs.rmSync(path.join(path.dirname(apiDataPath), entry), {recursive: true, force: true});
        }
    }
    fs.rmSync(path.join(path.dirname(apiDataPath), 'assets'), {recursive: true, force: true});
}

function toOpenApi(apidocResult) {
    const apis = JSON.parse(apidocResult.data);
    const paths = {};
    const tags = new Map();

    for (const api of apis) {
        const group = (api.groupTitle || api.group || 'API').replaceAll('_>_', ' / ').replaceAll('_', ' ');
        tags.set(group, {name: group});
        const operation = {
            operationId: api.name,
            summary: stripHtml(api.title.replace(/^\[[^\]]+\]\s*/, '')),
            tags: [group],
            responses: {},
        };
        const parameters = [...fields(api.parameter), ...fields(api.query)];
        const bodyFields = (api.body || []).map(field => ({
            name: field.field.split('.').at(-1),
            description: stripHtml(field.description || ''),
            required: !field.optional,
            schema: {type: openApiType(field.type)},
        }));
        const headers = fields(api.header);
        const headerParameters = headers.filter(field => !['signature', 'timestamp'].includes(field.name));
        const queryParameters = [
            ...fields(api.query).map(field => ({...field, in: 'query'})),
            ...headers.filter(field => ['signature', 'timestamp'].includes(field.name)).map(field => ({...field, in: 'query'})),
        ];

        if (api.type.toLowerCase() === 'get' || api.type.toLowerCase() === 'delete') {
            operation.parameters = [
                ...fields(api.parameter).map(field => ({...field, in: 'query'})),
                ...headerParameters.map(field => ({...field, in: 'header'})),
                ...queryParameters.map(field => ({...field, in: 'query'})),
            ];
        } else {
            operation.parameters = [
                ...headerParameters.map(field => ({...field, in: 'header'})),
                ...queryParameters.map(field => ({...field, in: 'query'})),
            ];
            if (parameters.length || bodyFields.length) {
                operation.requestBody = {
                    required: true,
                    content: {'application/json': {schema: objectSchema([...parameters, ...bodyFields])}},
                };
            }
        }

        const responseFields = fields(api.success);
        operation.responses['200'] = {
            description: '业务响应',
            content: {'application/json': {schema: responseSchema(responseFields)}},
        };
        paths[api.url] ??= {};
        paths[api.url][api.type.toLowerCase()] = operation;
    }

    return {
        openapi: '3.0.3',
        info: {
            title: apidocResult.project.title || apidocResult.project.name,
            version: apidocResult.project.version || '1.0.0',
            description: apidocResult.project.description || '',
        },
        servers: [{url: apidocResult.project.sampleUrl || '/'}],
        tags: [...tags.values()],
        paths,
    };
}

function fields(section) {
    const sourceFields = Array.isArray(section) ? section : Object.values(section?.fields || {}).flat();
    return sourceFields.map(field => ({
        name: field.field.split('.').at(-1),
        description: stripHtml(field.description || ''),
        required: !field.optional,
        schema: {type: openApiType(field.type)},
    }));
}

function objectSchema(properties) {
    return {
        type: 'object',
        properties: Object.fromEntries(properties.map(field => [field.name, {type: field.schema.type, description: field.description}])),
        required: properties.filter(field => field.required).map(field => field.name),
    };
}

function responseSchema(responseFields) {
    const dataProperties = {};
    for (const field of responseFields) {
        const parts = field.name.split('.');
        if (parts[0] !== 'data' || parts.length < 2) continue;
        let properties = dataProperties;
        for (const part of parts.slice(1, -1)) {
            properties[part] ??= {type: 'object', properties: {}};
            properties = properties[part].properties;
        }
        properties[parts.at(-1)] = {type: field.schema.type, description: field.description};
    }
    return {
        type: 'object',
        properties: {
            code: {type: 'integer', description: '业务状态码，200 表示成功'},
            message: {type: 'string', description: '处理结果提示'},
            data: {type: 'object', properties: dataProperties},
        },
        required: ['code', 'message', 'data'],
    };
}

function openApiType(type) {
    if (type.startsWith('Object[]')) return 'array';
    return ({Number: 'integer', String: 'string', Boolean: 'boolean', Object: 'object'})[type] || 'string';
}

function stripHtml(value) {
    return value.replace(/<[^>]*>/g, '').replaceAll('&lt;', '<').replaceAll('&gt;', '>').replaceAll('&amp;', '&').trim();
}
