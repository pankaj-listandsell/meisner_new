<?php
namespace Modules\Template\Blocks\HomeSection;

use Modules\Template\Blocks\BaseBlock;

class LogosSlider extends BaseBlock
{
    public function getName()
    {
        return __('Logos Slider');
    }

    public function getOptions()
    {
        return [
            'settings' => [
                [
                    'id'        => 'title',
                    'type'      => 'input',
                    'inputType' => 'text',
                    'label'     => __('Title'),
                    'std'       => 'Unsere Präsenz auf renommierten Bewertungs- und Branchenportalen',
                ],
                [
                    'id'          => 'list_item',
                    'type'        => 'listItem',
                    'label'       => __('Logo(s)'),
                    'title_field' => 'name',
                    'std'         => $this->defaultLogos(),
                    'settings'    => [
                        [
                            'id'        => 'name',
                            'type'      => 'input',
                            'inputType' => 'text',
                            'label'     => __('Name (alt text, shown as text if there is no logo)')
                        ],
                        [
                            'id'        => 'link',
                            'type'      => 'input',
                            'inputType' => 'text',
                            'label'     => __('Link')
                        ],
                        [
                            'id'    => 'image',
                            'type'  => 'uploader',
                            'label' => __('Logo')
                        ],
                        [
                            'id'        => 'logo_file',
                            'type'      => 'input',
                            'inputType' => 'text',
                            'label'     => __('Logo file path (only used if no logo is uploaded above)')
                        ],
                        [
                            'id'    => 'show_name',
                            'type'  => 'checkbox',
                            'label' => __('Show name next to the logo (for icon-only logos)')
                        ],
                    ]
                ]
            ],
            'category'  => __("Home Page"),
            'is_global' => false
        ];
    }

    /** Prefilled when the section is added in the page builder; editable there afterwards. */
    protected function defaultLogos()
    {
        $logos = [
            ['ProvenExpert', 'provenexpert.svg', 'https://www.provenexpert.com/de-de/meissner-entruempelung/'],
            ['Filmcommission Berlin Brandenburg', 'filmcommission-berlin-brandenburg.svg', 'https://www.bbfc-cloud.de/de/public/companies/meissner-entruempelung-wohnungsaufloesung-entsorgung'],
            ['Haustechnikverzeichnis', 'haustechnikverzeichnis.svg', 'https://www.haustechnikverzeichnis.de/firma/meissner-entruempelung.1'],
            ['Gelbe Seiten', 'gelbe-seiten.svg', 'https://www.gelbeseiten.de/gsbiz/ae1f2830-0463-4b3e-935c-f8d9865bd553'],
            ['ratedo.de', 'ratedo.svg', 'https://www.ratedo.de/profil/meissner-entruempelung'],
            ['Wer kennt den Besten', 'wer-kennt-den-besten.svg', 'https://www.werkenntdenbesten.de/e/112443215/umzugsunternehmen/berlin/meissner-entruempelung-bewertungen.html'],
            ['Umzugsprofifinder', 'umzugsprofifinder.png', 'https://umzugsprofifinder.de/firma/meissner-entrumpelung-wohnungsauflosung-entsorgung-2'],
        ];

        return array_map(function ($logo) {
            return [
                '_active'   => false,
                'name'      => $logo[0],
                'link'      => $logo[2],
                'image'     => '',
                'logo_file' => '/assests/img/portale/' . $logo[1],
                'show_name' => $logo[0] === 'Umzugsprofifinder', // its logo is only an icon
            ];
        }, $logos);
    }

    public function content($model = [])
    {
        return view('Template::frontend.blocks.home_section.logos_slider', $model);
    }

}
