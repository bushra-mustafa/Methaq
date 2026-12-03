import { test } from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import ts from 'typescript';

function pageProps(path: string): string[] {
    const source = ts.createSourceFile(path, readFileSync(path, 'utf8'), ts.ScriptTarget.Latest, true);
    let exportedName: string | undefined;
    for (const statement of source.statements) {
        if (ts.isExportDeclaration(statement) && statement.exportClause && ts.isNamedExports(statement.exportClause)) {
            exportedName = statement.exportClause.elements.find((entry) => entry.name.text === 'default')?.propertyName?.text;
        }
    }
    const component = source.statements.find((statement): statement is ts.FunctionDeclaration =>
        ts.isFunctionDeclaration(statement) && (
            statement.name?.text === exportedName ||
            Boolean(statement.modifiers?.some((modifier) => modifier.kind === ts.SyntaxKind.DefaultKeyword))
        ));
    assert.ok(component, `${path}: default page component must exist`);
    const props = component.parameters[0]?.name;
    assert.ok(props && ts.isObjectBindingPattern(props), `${path}: page props must be inspectable`);
    return props.elements.map((entry) => (entry.propertyName ?? entry.name).getText(source)).sort();
}

test('the shipped create-event page consumes the same props as the current Laravel-facing page', () => {
    const page = 'resources/js/Pages/App/Events/Create.tsx';
    const manifest = JSON.parse(readFileSync('public/build/manifest.json', 'utf8')) as Record<string, { file: string }>;
    assert.ok(manifest[page], 'Create page must be included in the production manifest');
    assert.deepEqual(pageProps(`public/build/${manifest[page].file}`), pageProps(page),
        'Production assets are stale: rebuild the frontend with the current backend release.');
});
