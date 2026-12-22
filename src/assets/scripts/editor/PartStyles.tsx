/**
 * PartStyles - Styles for the parts of a block, such as the links of a menu, the title of posts or the active tab of the tabs.
 *
 * Shown under Styles in the block settings, and rendered by BlockWrapper for every block with parts. The parts of each block,
 * with the styles they support, are defined by Component::$parts and localized as window.wpcParts by Blocks. Plugins add the
 * parts of their blocks to window.wpcParts as well, and render this panel as window.wpcEditor.PartStyles (see part-styles.ts).
 * A background that is mapped to a custom property (variables) is read by scripts as a color, so it can't be a gradient. Each part opens
 * a popover with its styles: text color, background (color or gradient), typography, border and spacing, using the colors,
 * gradients, fonts and font sizes of the theme. The styles are stored in the styles attribute as part => style => value,
 * and output as css by Parts.
 */
const wp = (window as any).wp;
const { __ } = wp.i18n;
const components = wp.components;
const { Button, Dropdown, FontSizePicker, SelectControl } = components;
const ToolsPanel = components.ToolsPanel || components.__experimentalToolsPanel;
const ToolsPanelItem = components.ToolsPanelItem || components.__experimentalToolsPanelItem;
const UnitControl = components.UnitControl || components.__experimentalUnitControl;
const DropdownContentWrapper = components.DropdownContentWrapper || components.__experimentalDropdownContentWrapper;
const { useSelect, useDispatch } = wp.data;
const blockEditor = wp.blockEditor;
const { InspectorControls, useBlockEditContext } = blockEditor;
const ColorGradientControl = blockEditor.ColorGradientControl || blockEditor.__experimentalColorGradientControl;
const FontFamilyControl = blockEditor.FontFamilyControl || blockEditor.__experimentalFontFamilyControl;
const FontAppearanceControl = blockEditor.FontAppearanceControl || blockEditor.__experimentalFontAppearanceControl;
const LineHeightControl = blockEditor.LineHeightControl || blockEditor.__experimentalLineHeightControl;
const LetterSpacingControl = blockEditor.LetterSpacingControl || blockEditor.__experimentalLetterSpacingControl;
const TextTransformControl = blockEditor.TextTransformControl || blockEditor.__experimentalTextTransformControl;
const TextDecorationControl = blockEditor.TextDecorationControl || blockEditor.__experimentalTextDecorationControl;
const useColorsAndGradients = blockEditor.useMultipleOriginColorsAndGradients || blockEditor.__experimentalUseMultipleOriginColorsAndGradients;
const useSettings = blockEditor.useSettings || ((...paths: string[]) => paths.map((path) => blockEditor.useSetting(path)));

interface Part {
    label: string;
    selector: string;
    supports: string[];
    variables?: Record<string, string>;
}

type PartValues = Record<string, string>;

/**
 * Presets of the theme may be grouped by origin (theme, custom, default), or be a list
 */
function flatten<T>(presets: T[] | Record<string, T[]> | undefined): T[] {
    if (!presets) {
        return [];
    }

    return Array.isArray(presets) ? presets : ([] as T[]).concat(...Object.values(presets));
}

/**
 * The controls for the styles of a part
 */
function PartControls({ part, values, onChange }: { part: Part; values: PartValues; onChange: (styles: PartValues) => void }) {
    const colors = useColorsAndGradients ? useColorsAndGradients() : {};
    const [fontSizes, fontFamilies] = useSettings('typography.fontSizes', 'typography.fontFamilies');
    const supports = part.supports || [];
    const set = (style: string, value?: string) => onChange({ [style]: value || '' });

    const color = (style: string, label: string, withGradients = false) => {
        const value = values[style] || '';
        const isGradient = value.indexOf('gradient(') !== -1;

        return ColorGradientControl ? (
            <ColorGradientControl
                label={label}
                colorValue={isGradient ? undefined : value || undefined}
                gradientValue={withGradients && isGradient ? value : undefined}
                colors={colors.colors}
                gradients={withGradients ? colors.gradients : undefined}
                disableCustomGradients={!withGradients}
                onColorChange={(next?: string) => set(style, next)}
                onGradientChange={withGradients ? (next?: string) => set(style, next) : undefined}
                clearable
                __experimentalIsRenderedInSidebar
            />
        ) : null;
    };

    return (
        <div className="wpc-part-controls">
            {supports.includes('color') && color('color', __('Text Color', "wp-components"))}
            {supports.includes('background') && color('background', __('Background', "wp-components"), !(part.variables && part.variables.background))}
            {supports.includes('typography') && (
                <>
                    {FontFamilyControl && flatten(fontFamilies).length > 0 && (
                        <FontFamilyControl
                            fontFamilies={flatten(fontFamilies)}
                            value={values.fontFamily || ''}
                            onChange={(next?: string) => set('fontFamily', next)}
                            __nextHasNoMarginBottom
                            __next40pxDefaultSize
                        />
                    )}
                    <FontSizePicker
                        fontSizes={flatten(fontSizes)}
                        value={values.fontSize || undefined}
                        onChange={(next?: string | number) => set('fontSize', next ? String(next) : '')}
                        withReset={false}
                        __next40pxDefaultSize
                    />
                    {FontAppearanceControl && (
                        <FontAppearanceControl
                            value={{ fontStyle: values.fontStyle, fontWeight: values.fontWeight }}
                            onChange={(next: { fontStyle?: string; fontWeight?: string }) => onChange({ fontStyle: next.fontStyle || '', fontWeight: next.fontWeight || '' })}
                            __nextHasNoMarginBottom
                            __next40pxDefaultSize
                        />
                    )}
                    {LineHeightControl && (
                        <LineHeightControl
                            value={values.lineHeight}
                            onChange={(next?: string) => set('lineHeight', next)}
                            __nextHasNoMarginBottom
                            __next40pxDefaultSize
                        />
                    )}
                    {LetterSpacingControl && (
                        <LetterSpacingControl
                            value={values.letterSpacing}
                            onChange={(next?: string) => set('letterSpacing', next)}
                            __next40pxDefaultSize
                        />
                    )}
                    {TextTransformControl && (
                        <TextTransformControl
                            value={values.textTransform}
                            onChange={(next?: string) => set('textTransform', next === values.textTransform ? '' : next)}
                        />
                    )}
                    {TextDecorationControl && (
                        <TextDecorationControl
                            value={values.textDecoration}
                            onChange={(next?: string) => set('textDecoration', next === values.textDecoration ? '' : next)}
                        />
                    )}
                    <SelectControl
                        label={__('Text Alignment', "wp-components")}
                        value={values.textAlign || ''}
                        options={[
                            { label: __('Default', "wp-components"), value: '' },
                            { label: __('Left', "wp-components"), value: 'left' },
                            { label: __('Center', "wp-components"), value: 'center' },
                            { label: __('Right', "wp-components"), value: 'right' },
                            { label: __('Justify', "wp-components"), value: 'justify' },
                        ]}
                        onChange={(next: string) => set('textAlign', next)}
                        __nextHasNoMarginBottom
                        __next40pxDefaultSize
                    />
                </>
            )}
            {supports.includes('border') && (
                <>
                    {color('borderColor', __('Border Color', "wp-components"))}
                    {UnitControl && (
                        <UnitControl
                            label={__('Border Radius', "wp-components")}
                            value={values.borderRadius || ''}
                            onChange={(next?: string) => set('borderRadius', next)}
                            __next40pxDefaultSize
                        />
                    )}
                </>
            )}
            {supports.includes('spacing') && UnitControl && (
                <>
                    <UnitControl
                        label={__('Padding', "wp-components")}
                        value={values.padding || ''}
                        onChange={(next?: string) => set('padding', next)}
                        __next40pxDefaultSize
                    />
                    <UnitControl
                        label={__('Margin', "wp-components")}
                        value={values.margin || ''}
                        onChange={(next?: string) => set('margin', next)}
                        __next40pxDefaultSize
                    />
                </>
            )}
        </div>
    );
}

/**
 * The button of a part, which shows the colors that are set and the number of styles
 */
function PartToggle({ label, values, isOpen, onToggle }: { label: string; values: PartValues; isOpen: boolean; onToggle: () => void }) {
    const swatch = values.background || values.color || values.borderColor;
    const count = Object.keys(values).length;

    return (
        <Button className="wpc-part-toggle" onClick={onToggle} aria-expanded={isOpen} __next40pxDefaultSize>
            <span className="wpc-part-swatch" style={{ background: swatch || 'transparent' }} />
            <span className="wpc-part-label">{label}</span>
            {count > 0 && <span className="wpc-part-count">{count}</span>}
        </Button>
    );
}

export default function PartStyles() {
    const { name, clientId } = useBlockEditContext();
    const parts: Record<string, Part> | undefined = ((window as any).wpcParts || {})[name];
    const styles: Record<string, PartValues> = useSelect((select: any) => (select('core/block-editor').getBlockAttributes(clientId) || {}).styles, [clientId]) || {};
    const { updateBlockAttributes } = useDispatch('core/block-editor');

    if (!parts || !Object.keys(parts).length || !ToolsPanel) {
        return null;
    }

    const valuesOf = (part: string): PartValues => (styles[part] && typeof styles[part] === 'object' ? styles[part] : {});

    // Updates the styles of a part, and removes empty values and parts
    const setStyles = (part: string, changes: PartValues | null) => {
        const updated: Record<string, PartValues> = {};

        Object.keys(styles).forEach((key) => {
            if (key !== part && styles[key] && typeof styles[key] === 'object') {
                updated[key] = styles[key];
            }
        });

        const values: PartValues = changes ? { ...valuesOf(part), ...changes } : {};

        Object.keys(values).forEach((style) => {
            if (!values[style]) {
                delete values[style];
            }
        });

        if (Object.keys(values).length) {
            updated[part] = values;
        }

        updateBlockAttributes(clientId, { styles: updated });
    };

    return (
        <InspectorControls group="styles">
            <ToolsPanel
                label={__('Part Styles', "wp-components")}
                panelId={clientId}
                resetAll={() => updateBlockAttributes(clientId, { styles: {} })}
            >
                {Object.entries(parts).map(([key, part]) => (
                    <ToolsPanelItem
                        key={key}
                        label={part.label}
                        panelId={clientId}
                        hasValue={() => Object.keys(valuesOf(key)).length > 0}
                        onDeselect={() => setStyles(key, null)}
                        isShownByDefault
                        className="wpc-part-item"
                    >
                        <Dropdown
                            className="wpc-part-dropdown"
                            popoverProps={{ placement: 'left-start', offset: 36, shift: true }}
                            renderToggle={({ isOpen, onToggle }: { isOpen: boolean; onToggle: () => void }) => (
                                <PartToggle label={part.label} values={valuesOf(key)} isOpen={isOpen} onToggle={onToggle} />
                            )}
                            renderContent={() => (
                                <DropdownContentWrapper paddingSize="medium">
                                    <PartControls part={part} values={valuesOf(key)} onChange={(changes) => setStyles(key, changes)} />
                                </DropdownContentWrapper>
                            )}
                        />
                    </ToolsPanelItem>
                ))}
            </ToolsPanel>
        </InspectorControls>
    );
}
