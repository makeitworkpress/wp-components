/**
 * Defines the custom header scripts
 */
import Component from "@scripts/types/component";
import { SlideToggle, FadeToggle } from "@scripts/helpers/utils";

const Header: Component = {

    elements: document.getElementsByClassName('molecule-header') as HTMLCollectionOf<HTMLElement>,
    carts: document.querySelectorAll('.molecule-header .atom-cart-icon') as NodeListOf<HTMLElement>,
    position: window.scrollY,

    init() {

        if( ! this.elements || this.elements.length < 1 ) {
            return;
        }

        for(const header of this.elements) {
            this.cssHandler(header);
            this.scrollHandler(header);
        }


    },

    /**
     * Set-up necessary css adjustments
     *
     * @param header HTML Element The passed header
     */
    cssHandler(header: HTMLElement): void {

        /**
         * Adapts the top-padding for the main section that follows the header, so it won't overlap
         */
        if( header.classList.contains('molecule-header-fixed') ) {
            const mainElement = this.getMain(header);

            if( mainElement ) {
                mainElement.style.paddingTop = header.clientHeight + 'px';
            }

        }
    },

    /**
     * Returns the main element that follows the header, if any.
     * Within block themes, the header is wrapped by its template part, which is followed by the main element.
     *
     * @param header HTMLElement The given header
     */
    getMain(header: HTMLElement): HTMLElement | null {

        let element: Element | null = header.nextElementSibling;

        if( ! element && header.parentElement && header.parentElement.classList.contains('wp-block-template-part') ) {
            element = header.parentElement.nextElementSibling;
        }

        return element && element.tagName === 'MAIN' ? element as HTMLElement : null;
    },

    /**
     * Handles any scroll-related events to the selected header
     * @param header HTMLElement The given header
     */
    scrollHandler(header: HTMLElement): void {

        let up: boolean = false;

        window.addEventListener('scroll', () => {
            let positionFromTop:number = window.scrollY;

            if( header.classList.contains('molecule-header-fixed') ) {
                if( positionFromTop > 5 ) {
                    header.classList.add('molecule-header-scrolled');
                    header.classList.remove('molecule-header-top');
                } else {
                    header.classList.remove('molecule-header-scrolled');
                    header.classList.add('molecule-header-top');
                }
            }

            if( header.classList.contains('molecule-header-headroom') ) {
                if( positionFromTop > this.position && ! up ) {
                    up = ! up;
                    SlideToggle(header);
                } else if( positionFromTop < this.position && up ) {
                    up = ! up;
                    SlideToggle(header);
                }

                this.position = positionFromTop;
            }
        });
    }

};



export default Header;
