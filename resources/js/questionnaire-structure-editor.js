export function moveQuestion(ids, source, target, after = false) {
    if (source === target || !ids.includes(source) || !ids.includes(target)) return ids;
    const moved = ids.filter(id => id !== source);
    moved.splice(moved.indexOf(target) + Number(after), 0, source);
    return moved;
}

export function confirmStructure(structure, expected) {
    if (!/^[a-f0-9]{64}$/.test(structure?.revision ?? '') ||
        !Array.isArray(structure.ids) ||
        structure.ids.length !== expected.length ||
        structure.ids.some((id, index) => !Number.isSafeInteger(id) || String(id) !== expected[index])) {
        throw Object.assign(new Error('El servidor no confirmó el orden. Consulta la versión actual antes de repetir la operación.'), {
            uncertain: true,
        });
    }

    return structure.revision;
}

export function createStructureCoordinator({ blocked, changed, failed }) {
    let busy = false;
    let requiresReview = false;

    return {
        get busy() { return busy; },
        get requiresReview() { return requiresReview; },
        async run({ prepare = () => true, send, confirm }) {
            if (busy || requiresReview || blocked()) return false;
            busy = true;
            changed();
            try {
                if (!await prepare()) return false;
                const result = await send();
                confirm(result);
                return true;
            } catch (error) {
                requiresReview = Boolean(error.uncertain || [404, 409].includes(error.status)
                    || error.fields?.includes('structure_revision'));
                failed(error, requiresReview);
                return false;
            } finally {
                busy = false;
                changed();
            }
        },
    };
}
