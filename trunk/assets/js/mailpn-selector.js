(function($) {
    'use strict';

    class MAILPN_Selector {
        constructor(element, options = {}) {
            this.element = element;
            this.options = {
                multiple: $(element).prop('multiple'),
                searchable: true,
                placeholder: 'Select an option...',
                searchThreshold: 5,
                ...options
            };
            
            this.selectedValues = [];
            this.isOpen = false;
            // Get placeholder from attribute or empty option
            this.placeholder = $(this.element).attr('placeholder') || $(this.element).find('option[value=""]').text() || '';
            this.init();
        }

        init() {
            // Create the selector structure
            this.createStructure();
            this.bindEvents();
            // Only on initialization, sync visual with original select
            this.updateDisplay();
        }

        createStructure() {
            const wrapper = $('<div class="mailpn-selector"></div>');
            const control = $('<div class="mailpn-selector__control"></div>');
            const valueContainer = $('<div class="mailpn-selector__value-container"></div>');
            const input = $('<input type="text" class="mailpn-selector__input" aria-label="Search" />');
            const indicator = $('<span class="mailpn-selector__indicator"><i class="material-icons-outlined mailpn-selector__indicator-icon">keyboard_arrow_down</i></span>');
            
            valueContainer.append(input);
            control.append(valueContainer, indicator);
            wrapper.append(control);
            
            this.menu = $('<div class="mailpn-selector__menu mailpn-display-none-soft"></div>');
            
            if (this.options.searchable) {
                const searchContainer = $('<div class="mailpn-selector__search"></div>');
                const searchInput = $('<input type="text" placeholder="Search..." aria-label="Search" />');
                searchContainer.append(searchInput);
                this.menu.append(searchContainer);
                this.searchInput = searchInput;
            }
            
            this.optionsContainer = $('<div class="mailpn-selector__options"></div>');
            this.menu.append(this.optionsContainer);
            
            wrapper.append(this.menu);
            $(this.element)
                .css({
                    position: 'absolute',
                    opacity: 0.01,
                    height: '1px',
                    width: '1px',
                    padding: 0,
                    margin: '-1px',
                    overflow: 'hidden',
                    clip: 'rect(0,0,0,0)',
                    whiteSpace: 'nowrap',
                    border: 0
                })
                .after(wrapper);
            
            this.wrapper = wrapper;
            this.control = control;
            this.valueContainer = valueContainer;
            this.input = input;
        }

        bindEvents() {
            // Toggle menu
            this.control.on('click', (e) => {
                e.stopPropagation();
                this.toggleMenu();
            });

            // Close menu when clicking outside
            $(document).on('click', (e) => {
                if (!this.wrapper.has(e.target).length) {
                    this.closeMenu();
                }
            });

            // Handle option selection
            this.menu.on('click', '.mailpn-selector__option', (e) => {
                const option = $(e.currentTarget);
                const value = option.data('value');
                const label = option.text();
                const optionStyle = option.attr('style');

                const wasSelected = this.selectedValues.includes(value);

                if (this.options.multiple) {
                    this.toggleValue(value, label, optionStyle);
                } else {
                    this.setValue(value, label, optionStyle);
                    this.closeMenu();
                }

                // Update class according to new state
                if (this.options.multiple) {
                    if (wasSelected) {
                        option.removeClass('-selector__option--is-selected');
                    } else {
                        option.addClass('-selector__option--is-selected');
                    }
                }
            });

            // Handle search
            if (this.options.searchable) {
                this.searchInput.on('input', (e) => {
                    this.filterOptions(e.target.value);
                });
            }

            // Handle keyboard navigation
            this.input.on('keydown', (e) => {
                switch(e.key) {
                    case 'Enter':
                        e.preventDefault();
                        this.toggleMenu();
                        break;
                    case 'Escape':
                        this.closeMenu();
                        break;
                }
            });
        }

        toggleMenu() {
            if (this.isOpen) {
                this.closeMenu();
            } else {
                this.openMenu();
            }
        }

        openMenu() {
            this.isOpen = true;
            this.control.addClass('-selector__control--is-open');
            this.menu.show();
            this.updateOptions();
            // Change icon to arrow up
            this.wrapper.find('.mailpn-selector__indicator-icon').text('keyboard_arrow_up');

            // Auto-focus on search input if it's visible
            if (this.options.searchable && this.searchInput && this.searchInput.parent().is(':visible')) {
                // Use setTimeout to ensure the menu is fully rendered before focusing
                setTimeout(() => {
                    this.searchInput.focus();
                }, 10);
            }
        }

        closeMenu() {
            this.isOpen = false;
            this.control.removeClass('-selector__control--is-open');
            this.menu.hide();
            // Change icon to arrow down
            this.wrapper.find('.mailpn-selector__indicator-icon').text('keyboard_arrow_down');
        }

        updateOptions() {
            const options = $(this.element).find('option');
            this.optionsContainer.empty();

            options.each((_, option) => {
                const $option = $(option);
                const value = $option.val();
                const label = $option.text();

                // Do not show empty option
                if (value === '') return;

                const isSelected = this.selectedValues.includes(value);

                const optionElement = $('<div class="mailpn-selector__option"></div>')
                    .text(label)
                    .data('value', value);

                // Copy style attribute from original option
                const optionStyle = $option.attr('style');
                if (optionStyle) {
                    optionElement.attr('style', optionStyle);
                }

                if (isSelected) {
                    optionElement.addClass('-selector__option--is-selected');
                }

                this.optionsContainer.append(optionElement);
            });

            // Show search if options exceed threshold
            if (this.options.searchable && options.length > this.options.searchThreshold) {
                this.searchInput.parent().show();
            } else {
                this.searchInput.parent().hide();
            }
        }

        filterOptions(searchTerm) {
            const options = this.optionsContainer.find('.mailpn-selector__option');
            const term = searchTerm.toLowerCase();

            // Function to normalize text by removing accents
            const normalizeText = (text) => {
                return text.normalize('NFD')
                          .replace(/[\u0300-\u036f]/g, '') // Remove diacritics (accents)
                          .toLowerCase();
            };

            options.each((_, option) => {
                const $option = $(option);
                const text = $option.text();
                const normalizedText = normalizeText(text);
                const normalizedTerm = normalizeText(term);
                $option.toggle(normalizedText.includes(normalizedTerm));
            });
        }

        toggleValue(value, label, optionStyle) {
            if (value === '') return;
            if (this.selectedValues.includes(value)) {
                this.removeAllSelectedValue(value);
                return;
            }
            this.selectedValues.push(value);
            this.addSelectedValue(value, label, optionStyle);
            this.updateOriginalSelect();
        }

        setValue(value, label, optionStyle) {
            this.selectedValues = [value];
            this.valueContainer.empty();
            this.addSelectedValue(value, label, optionStyle);
            this.updateOriginalSelect();
        }

        addSelectedValue(value, label, optionStyle) {
            // Remove placeholder if exists
            this.valueContainer.find('.mailpn-selector__placeholder').remove();
            if (this.options.multiple) {
                const valueElement = $('<div class="mailpn-selector__multi-value"></div>');
                const labelElement = $('<span class="mailpn-selector__multi-value__label"></span>').text(label);
                const removeButton = $('<span class="mailpn-selector__multi-value__remove"><i class="material-icons-outlined mailpn-icon-close">close</i></span>');

                valueElement.attr('data-value', value);

                // Apply style from option
                if (optionStyle) {
                    labelElement.attr('style', optionStyle);
                }

                removeButton.on('click', (e) => {
                    e.stopPropagation();
                    this.removeAllSelectedValue(value);
                    // Also remove selected class from the option in the dropdown menu
                    this.optionsContainer.find('.mailpn-selector__option').each(function() {
                        if ($(this).data('value') == value) {
                            $(this).removeClass('-selector__option--is-selected');
                        }
                    });
                });

                valueElement.append(labelElement, removeButton);
                this.valueContainer.append(valueElement);
            } else {
                // Single select: text + x to remove
                const valueElement = $('<span class="mailpn-selector__single-value"></span>');
                const labelElement = $('<span class="mailpn-selector__single-value__label"></span>').text(label);
                const removeButton = $('<span class="mailpn-selector__single-value__remove"><i class="material-icons-outlined mailpn-icon-close">close</i></span>');

                // Apply style from option
                if (optionStyle) {
                    labelElement.attr('style', optionStyle);
                }

                removeButton.on('click', (e) => {
                    e.stopPropagation();
                    // Clear selection
                    this.selectedValues = [];
                    this.valueContainer.empty();
                    this.valueContainer.find('.mailpn-selector__placeholder').remove();
                    this.updateOriginalSelect();
                    if (this.placeholder) {
                        this.input.hide();
                        this.valueContainer.append('<span class="mailpn-selector__placeholder">' + this.placeholder + '</span>');
                    }
                });
                valueElement.append(labelElement, removeButton);
                this.valueContainer.append(valueElement);
            }
        }

        removeAllSelectedValue(value) {
            // Remove all occurrences from the array
            this.selectedValues = this.selectedValues.filter(v => v !== value);
            // Remove all visual elements
            this.valueContainer.find(`[data-value="${value}"]`).remove();
            this.updateOriginalSelect();
            // If there are no selected values, show the placeholder and hide the input
            if (this.selectedValues.length === 0 && this.placeholder) {
                this.input.hide();
                this.valueContainer.find('.mailpn-selector__placeholder').remove();
                this.valueContainer.append('<span class="mailpn-selector__placeholder">' + this.placeholder + '</span>');
            } else {
                this.input.show();
            }
        }

        updateOriginalSelect() {
            const $select = $(this.element);
            
            if (this.options.multiple) {
                $select.find('option').prop('selected', false);
                this.selectedValues.forEach(value => {
                    $select.find(`option[value="${value}"]`).prop('selected', true);
                });
            } else {
                $select.val(this.selectedValues[0]);
            }

            $select.trigger('change');
        }

        updateDisplay() {
            const $select = $(this.element);
            const selectedOptions = $select.find('option:selected');
            this.selectedValues = [];
            this.valueContainer.empty();
            this.valueContainer.find('.mailpn-selector__placeholder').remove();

            // For single select: if only the empty value is selected, show only the placeholder
            if (
                !this.options.multiple &&
                selectedOptions.length === 1 &&
                selectedOptions[0].value === '' &&
                (selectedOptions.length === 0 && this.placeholder) ||
                (selectedOptions.length === 1 && selectedOptions[0].value === '' && this.placeholder)
            ) {
                this.input.hide();
                this.valueContainer.append('<span class="mailpn-selector__placeholder">' + this.placeholder + '</span>');
                return;
            } else {
                this.input.show();
            }

            selectedOptions.each((_, option) => {
                const $option = $(option);
                const value = $option.val();
                const label = $option.text();
                const optionStyle = $option.attr('style');
                if (value === '') return; // Skip empty value (placeholder)
                this.selectedValues.push(value);
                this.addSelectedValue(value, label, optionStyle);
            });
        }
    }

    // jQuery plugin initialization
    $.fn.MAILPN_Selector = function(options) {
        return this.each(function() {
            if (!$(this).data('-selector')) {
                $(this).data('-selector', new MAILPN_Selector(this, options));
            }
        });
    };

    // Global handlers outside of class: close selector when clicking outside or pressing ESC
    $(document).on('mousedown touchstart', function(e) {
        var $target = $(e.target);
        if (!$target.closest('.mailpn-selector').length) {
            $('.mailpn-selector__menu:visible').each(function() {
                var $menu = $(this);
                $menu.hide();
                $menu.closest('.mailpn-selector').find('.mailpn-selector__control').removeClass('-selector__control--is-open');
                $menu.closest('.mailpn-selector').find('.mailpn-selector__indicator-icon').text('keyboard_arrow_down');
            });
        }
    });

    $(document).on('keyup', function(e) {
        if (e.key === 'Escape') {
            $('.mailpn-selector__menu:visible').each(function() {
                var $menu = $(this);
                $menu.hide();
                $menu.closest('.mailpn-selector').find('.mailpn-selector__control').removeClass('-selector__control--is-open');
                $menu.closest('.mailpn-selector').find('.mailpn-selector__indicator-icon').text('keyboard_arrow_down');
            });
        }
    });

})(jQuery); 