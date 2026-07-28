<?php


declare(strict_types=1);

use Doctrine\DBAL\Types\Types;

$GLOBALS['TL_DCA']['tl_swoopde_sso'] = [
    'config' => [
        'dataContainer' => Contao\DC_Table::class,

        /*
         * Es soll nur einen Datensatz geben.
         *
         * Der Datensatz wird beim ersten Öffnen des Moduls automatisch
         * erzeugt und anschließend direkt zur Bearbeitung geöffnet.
         */
        'closed' => true,
        'notCopyable' => true,
        'notDeletable' => true,
        'enableVersioning' => true,

        'onload_callback' => [
            [
                'swoop_de_contao_sso.dca.configuration_callbacks',
                'ensureConfigurationRecord',
            ],
        ],

        'onsubmit_callback' => [
            [
                'swoop_de_contao_sso.dca.configuration_callbacks',
                'clearConfigurationCache',
            ],
        ],

        'sql' => [
            'keys' => [
                'id' => 'primary',
            ],
        ],
    ],

    'list' => [
        'sorting' => [
            'mode' => 1,
            'fields' => ['id'],
            'flag' => 11,
        ],

        'label' => [
            'fields' => [
                'issuer',
                'clientId',
            ],
            'format' => '%s – %s',
        ],

        'operations' => [
            'edit' => [
                'href' => 'act=edit',
                'icon' => 'edit.svg',
                'primary' => true,
            ],

            'show' => [
                'href' => 'act=show',
                'icon' => 'show.svg',
            ],
        ],
    ],

    'palettes' => [
        '__selector__' => [
            'enabled',
            'debugEnabled',
        ],

        'default' => '
        {provider_legend},
            enabled;

        {login_legend},
            autoRedirect,
            localLoginParameter;

        {provisioning_legend:hide},
            autoCreateUsers,
            linkByEmail,
            linkByUsername,
            updateProfile,
            defaultGroups;

        {claims_legend:hide},
            claimSubject,
            claimUsername,
            claimEmail,
            claimName;
            
        {debug_legend},
            debugEnabled;    
    ',
    ],

    'subpalettes' => [
        'enabled' => '
            issuer,
            clientId,
            clientSecret,
            scopes
        ',
        'debugEnabled' => '
            debugCredentials,
            debugLogFile
        ',
    ],

    'fields' => [
        'id' => [
            'sql' => [
                'type' => Types::INTEGER,
                'unsigned' => true,
                'autoincrement' => true,
            ],
        ],

        'tstamp' => [
            'sql' => [
                'type' => Types::INTEGER,
                'unsigned' => true,
                'default' => 0,
            ],
        ],

        'enabled' => [
            'inputType' => 'checkbox',
            'eval' => [
                'submitOnChange' => true,
                'tl_class' => 'w50',
            ],
            'sql' => [
                'type' => Types::BOOLEAN,
                'default' => false,
            ],
        ],
        'debugEnabled' => [
            'inputType' => 'checkbox',
            'eval' => [
                'submitOnChange' => true,
                'tl_class' => 'w50',
            ],
            'sql' => [
                'type' => 'boolean',
                'default' => false,
            ],
        ],
        'debugCredentials' => [
            'label' => &$GLOBALS['TL_LANG']['tl_swoopde_sso']['debugCredentials'],
            'inputType' => 'checkbox',
            'eval' => [
                'tl_class' => 'w50',
            ],
            'sql' => [
                'type' => 'boolean',
                'default' => false,
            ],
        ],

        'debugLogFile' => [
            'label' => &$GLOBALS['TL_LANG']['tl_swoopde_sso']['debugLogFile'],
            'inputType' => 'text',
            'default' => 'var/logs/oidc.log',
            'eval' => [
                'mandatory' => false,
                'maxlength' => 255,
                'decodeEntities' => true,
                'tl_class' => 'w100 clr',
            ],
            'sql' => [
                'type' => 'string',
                'length' => 255,
                'default' => 'var/logs/oidc.log',
            ],
        ],

        'issuer' => [
            'inputType' => 'text',

            'eval' => [
                'rgxp' => 'httpurl',
                'maxlength' => 255,
                'trailingSlash' => false,
                'decodeEntities' => true,
                'tl_class' => 'clr w100',
            ],

            'save_callback' => [
                [
                    'swoop_de_contao_sso.dca.configuration_callbacks',
                    'validateIssuer',
                ],
            ],


            'sql' => [
                'type' => Types::STRING,
                'length' => 255,
                'default' => '',
            ],
        ],

        'clientId' => [
            'inputType' => 'text',

            'eval' => [
                'maxlength' => 191,
                'tl_class' => 'w50',
            ],

            'sql' => [
                'type' => Types::STRING,
                'length' => 191,
                'default' => '',
            ],
        ],

        /*
         * Das Secret wird nie im Klartext angezeigt.
         *
         * Bei leerem Feld bleibt das bereits gespeicherte Secret bestehen.
         * Bei einem neuen Wert verschlüsselt der Save-Callback den Wert.
         */
        'clientSecret' => [
            'inputType' => 'text',

            'eval' => [
                'hideInput' => true,
                'doNotTrim' => true,
                'maxlength' => 255,

                'doNotSaveEmpty' => false,
                'doNotCopy' => true,
                'tl_class' => 'w50',
            ],

            'load_callback' => [
                [
                    'swoop_de_contao_sso.dca.configuration_callbacks',
                    'hideStoredClientSecret',
                ],
            ],

            'save_callback' => [
                [
                    'swoop_de_contao_sso.dca.configuration_callbacks',
                    'encryptClientSecret',
                ],
            ],

            'sql' => [
                'type' => Types::TEXT,
                'notnull' => false,
            ],
        ],

        'scopes' => [
            'inputType' => 'text',

            'default' => 'openid profile email',

            'eval' => [
                'maxlength' => 1024,
                'tl_class' => 'clr w100',
            ],

            'save_callback' => [
                [
                    'swoop_de_contao_sso.dca.configuration_callbacks',
                    'normalizeScopes',
                ],
            ],

            'sql' => [
                'type' => Types::STRING,
                'length' => 1024,
                'default' => 'openid profile email',
            ],
        ],

        'autoRedirect' => [
            'inputType' => 'checkbox',

            'default' => true,

            'eval' => [
                'tl_class' => 'w50',
            ],

            'sql' => [
                'type' => Types::BOOLEAN,
                'default' => true,
            ],
        ],

        'localLoginParameter' => [
            'inputType' => 'text',

            'default' => 'local',

            'eval' => [
                'mandatory' => true,
                'rgxp' => 'fieldname',
                'maxlength' => 64,
                'tl_class' => 'w50',
            ],

            'sql' => [
                'type' => Types::STRING,
                'length' => 64,
                'default' => 'local',
            ],
        ],

        'autoCreateUsers' => [
            'inputType' => 'checkbox',

            'default' => false,

            'eval' => [
                'submitOnChange' => true,
                'tl_class' => 'clr w50',
            ],

            'sql' => [
                'type' => Types::BOOLEAN,
                'default' => false,
            ],
        ],

        'linkByEmail' => [
            'inputType' => 'checkbox',

            'default' => true,

            'eval' => [
                'tl_class' => 'w50',
            ],

            'sql' => [
                'type' => Types::BOOLEAN,
                'default' => false,
            ],
        ],

        'linkByUsername' => [
            'inputType' => 'checkbox',

            'default' => false,

            'eval' => [
                'tl_class' => 'w50',
            ],

            'sql' => [
                'type' => Types::BOOLEAN,
                'default' => true,
            ],
        ],

        'updateProfile' => [
            'inputType' => 'checkbox',

            'default' => true,

            'eval' => [
                'tl_class' => 'w50',
            ],

            'sql' => [
                'type' => Types::BOOLEAN,
                'default' => true,
            ],
        ],

        'defaultGroups' => [
            'inputType' => 'checkboxWizard',

            'foreignKey' => 'tl_user_group.name',

            'eval' => [
                'multiple' => true,
                'tl_class' => 'clr',
            ],

            'relation' => [
                'type' => 'hasMany',
                'load' => 'lazy',
            ],

            'sql' => [
                'type' => Types::BLOB,
                'notnull' => false,
            ],
        ],

        'claimSubject' => [
            'inputType' => 'text',

            'default' => 'sub',

            'eval' => [
                'mandatory' => true,
                'maxlength' => 128,
                'tl_class' => 'w50',
            ],

            'sql' => [
                'type' => Types::STRING,
                'length' => 128,
                'default' => 'sub',
            ],
        ],

        'claimUsername' => [
            'inputType' => 'text',

            'default' => 'preferred_username',

            'eval' => [
                'mandatory' => true,
                'maxlength' => 128,
                'tl_class' => 'w50',
            ],

            'sql' => [
                'type' => Types::STRING,
                'length' => 128,
                'default' => 'preferred_username',
            ],
        ],

        'claimEmail' => [
            'inputType' => 'text',

            'default' => 'email',

            'eval' => [
                'mandatory' => true,
                'maxlength' => 128,
                'tl_class' => 'w50',
            ],

            'sql' => [
                'type' => Types::STRING,
                'length' => 128,
                'default' => 'email',
            ],
        ],

        'claimName' => [
            'inputType' => 'text',

            'default' => 'name',

            'eval' => [
                'mandatory' => true,
                'maxlength' => 128,
                'tl_class' => 'w50',
            ],

            'sql' => [
                'type' => Types::STRING,
                'length' => 128,
                'default' => 'name',
            ],
        ],
    ],
];