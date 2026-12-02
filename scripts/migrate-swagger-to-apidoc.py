from pathlib import Path
import re
import subprocess

FILES = [
    Path('app/Http/Admin/Controller/LoginController.php'),
    Path('app/Http/Admin/Controller/Permission/AdminController.php'),
    Path('app/Http/Admin/Controller/Permission/AdminOpLogController.php'),
    Path('app/Http/Admin/Controller/Permission/GroupController.php'),
    Path('app/Http/Admin/Controller/Permission/RuleController.php'),
    Path('app/Http/Common/Controller/OauthController.php'),
]
SCHEMA_FILE = 'app/Http/Common/ApiDocumentation.php'
schema_source = subprocess.run(
    ['git', 'show', f'6ac1f17:{SCHEMA_FILE}'], check=True, capture_output=True, text=True
).stdout


def attribute_blocks(source):
    blocks = []
    cursor = 0
    while True:
        start = source.find('#[OA\\', cursor)
        if start < 0:
            return blocks
        depth = 0
        quote = None
        escaped = False
        for index in range(start, len(source)):
            char = source[index]
            if quote:
                if escaped:
                    escaped = False
                elif char == '\\':
                    escaped = True
                elif char == quote:
                    quote = None
            elif char in ('"', "'"):
                quote = char
            elif char == '[':
                depth += 1
            elif char == ']':
                depth -= 1
                if depth == 0:
                    blocks.append((start, index + 1, source[start:index + 1]))
                    cursor = index + 1
                    break


def split_arguments(value):
    parts = []
    start = 0
    depth = 0
    quote = None
    escaped = False
    for index, char in enumerate(value):
        if quote:
            if escaped:
                escaped = False
            elif char == '\\':
                escaped = True
            elif char == quote:
                quote = None
        elif char in ('"', "'"):
            quote = char
        elif char in '([{':
            depth += 1
        elif char in ')]}':
            depth -= 1
        elif char == ',' and depth == 0:
            parts.append(value[start:index].strip())
            start = index + 1
    parts.append(value[start:].strip())
    return [part for part in parts if part]


def named_arguments(value):
    result = {}
    for part in split_arguments(value):
        match = re.match(r'(\w+)\s*:\s*(.*)$', part, re.S)
        if match:
            result[match.group(1)] = match.group(2).strip()
    return result


def unquote(value):
    return value.strip().strip("'").strip('\"')


def schema_type(value):
    return {
        'integer': 'Number', 'number': 'Number', 'string': 'String',
        'boolean': 'Boolean', 'array': 'Object[]', 'object': 'Object',
    }.get(unquote(value), 'Object')


def schema_properties(name):
    pattern = r"#\[OA\\Schema\(schema: '" + re.escape(name) + r"'.*?\)\]"
    match = re.search(pattern, schema_source, re.S)
    if not match:
        return []
    section = match.group(0)
    properties = []
    property_pattern = r"new OA\\Property\(property: '([^']+)'(.*?)(?=,\s*new OA\\Property|,\s*\],|\], type:|\),?\s*\])"
    for prop in re.finditer(property_pattern, section, re.S):
        details = prop.group(2)
        type_match = re.search(r"type: '([^']+)'", details)
        description_match = re.search(r"description: '([^']*)'", details)
        properties.append((
            schema_type(type_match.group(1) if type_match else 'string'),
            prop.group(1),
            description_match.group(1) if description_match else '',
        ))
    return properties


def parse_attribute(block):
    match = re.match(r'#\[OA\\(Get|Post|Put|Patch|Delete)\((.*)\)\]$', block, re.S)
    if not match:
        return None
    return match.group(1).lower(), named_arguments(match.group(2))


for file_path in FILES:
    source = file_path.read_text()
    source = re.sub(r'^use App\\Http\\Common\\ApiDocumentation;\n', '', source, flags=re.M)
    source = re.sub(r'^use Hyperf\\Swagger\\Annotation\\HyperfServer;\n', '', source, flags=re.M)
    source = re.sub(r'^use OpenApi\\Attributes as OA;\n', '', source, flags=re.M)
    source = re.sub(r"^#\[HyperfServer\('http'\)\]\n", '', source, flags=re.M)
    for start, end, block in reversed(attribute_blocks(source)):
        parsed = parse_attribute(block)
        if not parsed:
            continue
        method, values = parsed
        route = unquote(values.get('path', "''"))
        name = unquote(values.get('operationId', "''"))
        title = unquote(values.get('summary', name))
        description = unquote(values.get('description', "''"))
        tags = re.findall(r"'([^']+)'", values.get('tags', '[]'))
        group = 'ZeroOne API > ' + (' > '.join(tags[0].split('/')) if tags else 'API')
        lines = [
            f'@api {{{method}}} {route} [{group}] {title}',
            f'@apiName {name}',
            f'@apiGroup {group}',
        ]
        if description:
            lines.append(f'@apiDescription {description}')
        security = values.get('security', '')
        if 'ApiDocumentation::ADMIN' in security:
            lines.append('@apiUse AdminAuth')
        elif 'ApiDocumentation::SIGNATURE' in security:
            lines.append('@apiUse PublicAuth')

        query_parameters = values.get('parameters', '')
        query_pattern = r'new OA\\QueryParameter\((.*?)\)(?=,\s*(?:new OA|\])|$)'
        for query in re.finditer(query_pattern, query_parameters, re.S):
            fields = named_arguments(query.group(1))
            field = unquote(fields.get('name', "''"))
            description = unquote(fields.get('description', "''"))
            type_match = re.search(r"type:\s*'([^']+)'", fields.get('schema', ''))
            field_type = schema_type(type_match.group(1) if type_match else 'string')
            optional = fields.get('required', 'false') != 'true'
            field = f'[{field}]' if optional else field
            lines.append(f'@apiParam {{{field_type}}} {field}' + (f' {description}' if description else ''))

        request_body = values.get('requestBody', '')
        request_refs = re.findall(r"ref:\s*'#/components/schemas/([^']+)'", request_body)
        request_fields = []
        for reference in request_refs:
            request_fields.extend(schema_properties(reference))
        if not request_fields:
            inline_pattern = r"new OA\\Property\(property: '([^']+)'.*?type: '([^']+)'"
            request_fields = [(schema_type(prop.group(2)), prop.group(1), '') for prop in re.finditer(inline_pattern, request_body, re.S)]
        for field_type, field, description in request_fields:
            lines.append(f'@apiParam {{{field_type}}} {field}' + (f' {description}' if description else ''))

        response_refs = re.findall(r"ref:\s*'#/components/schemas/([^']+)'", values.get('responses', ''))
        for reference in response_refs:
            if reference in ('ApiResponse', 'ApiError'):
                continue
            fields = schema_properties(reference)
            if fields:
                for field_type, field, description in fields:
                    lines.append(f'@apiSuccess {{{field_type}}} data.{field}' + (f' {description}' if description else ''))
            else:
                lines.append(f'@apiSuccess {{Object}} data {reference}')

        # Body fields use apidoc's dedicated parser. It does not URL-validate them.
        if method in ('post', 'put', 'patch'):
            lines = [line.replace('@apiParam {', '@apiBody {', 1) if line.startswith('@apiParam {') else line for line in lines]
        replacement = '    /**\n' + '\n'.join(f'     * {line}' for line in lines) + '\n     */'
        source = source[:start] + replacement + source[end:]
    file_path.write_text(source)
