/**
 * Preview - Renders the server side preview of a block
 *
 * Blocks that display the data of a post, such as the title, date or content, have nothing to display in the site editor
 * when a template is edited without a post. Instead of an empty preview, these blocks show a placeholder with their name.
 */
const wp = (window as any).wp;
const { __ } = wp.i18n;
const { Placeholder } = wp.components;
const ServerSideRender = wp.serverSideRender;

interface PreviewProps {
  block: string;
  attributes: object;
}

/**
 * The placeholder for previews without output
 */
function EmptyPreview({ block }: { block: string }) {
  const blockType = wp.blocks.getBlockType(block);

  return (
    <Placeholder
      className="wpc-block-placeholder"
      icon={blockType?.icon?.src}
      label={blockType?.title || block}
      instructions={__(
        "Nothing to display here. In templates, this block displays the data of the post or page that is viewed, if available.",
        "wp-components",
      )}
    />
  );
}

/**
 * Usage in edit.tsx:
 * ```tsx
 * <Preview block="wpc/title" attributes={attributes} />
 * ```
 */
export default function Preview({ block, attributes }: PreviewProps) {
  return (
    <ServerSideRender
      httpMethod="POST"
      block={block}
      attributes={attributes}
      EmptyResponsePlaceholder={() => <EmptyPreview block={block} />}
    />
  );
}
