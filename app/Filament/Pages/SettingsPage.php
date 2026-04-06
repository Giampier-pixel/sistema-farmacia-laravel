<?php

namespace App\Filament\Pages;

use App\Models\Configuration;
use Filament\Forms\Components\Section;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Pages\Page;

class SettingsPage extends Page implements HasForms
{
    use InteractsWithForms;

    protected static ?string $navigationIcon  = 'heroicon-o-cog-6-tooth';
    protected static ?string $navigationLabel = 'Configuración';
    protected static ?string $title           = 'Configuración del Sistema';
    protected static ?int    $navigationSort  = 99;
    protected static string  $view            = 'filament.pages.settings-page';

    // Form fields
    public ?string $name              = null;
    public ?string $organization_name = null;
    public ?string $email             = null;
    public ?string $contact           = null;
    public ?string $email_contact     = null;
    public ?int    $percentage        = null;
    public ?string $timezone          = null;
    public bool    $email_notification = false;
    public bool    $sms_notification   = false;

    public function mount(): void
    {
        $config = Configuration::current();

        $this->form->fill([
            'name'               => $config->name,
            'organization_name'  => $config->organization_name,
            'email'              => $config->email,
            'contact'            => $config->contact,
            'email_contact'      => $config->email_contact,
            'percentage'         => $config->percentage,
            'timezone'           => $config->timezone ?? 'America/Lima',
            'email_notification' => (bool) $config->email_notification,
            'sms_notification'   => (bool) $config->sms_notification,
        ]);
    }

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Section::make('Datos de la Farmacia')
                    ->schema([
                        TextInput::make('name')
                            ->label('Nombre del Sistema')
                            ->maxLength(255),

                        TextInput::make('organization_name')
                            ->label('Nombre de la Organización / Farmacia')
                            ->maxLength(255),

                        TextInput::make('email')
                            ->label('Email Principal')
                            ->email()
                            ->maxLength(100),

                        TextInput::make('contact')
                            ->label('Teléfono / Contacto')
                            ->maxLength(255),

                        TextInput::make('email_contact')
                            ->label('Email de Contacto Público')
                            ->email()
                            ->maxLength(255),
                    ])
                    ->columns(2),

                Section::make('Operación')
                    ->schema([
                        TextInput::make('percentage')
                            ->label('Porcentaje de Cashback (%)')
                            ->numeric()
                            ->minValue(0)
                            ->maxValue(100)
                            ->suffix('%')
                            ->helperText('Porcentaje de cashback que se acredita al monedero electrónico del cliente'),

                        TextInput::make('timezone')
                            ->label('Zona Horaria')
                            ->helperText('Ej: America/Lima, America/Bogota, America/Mexico_City'),
                    ])
                    ->columns(2),

                Section::make('Notificaciones')
                    ->schema([
                        Toggle::make('email_notification')
                            ->label('Notificaciones por Email')
                            ->helperText('Enviar notificaciones del sistema por email'),

                        Toggle::make('sms_notification')
                            ->label('Notificaciones por SMS')
                            ->helperText('Enviar alertas por SMS (requiere proveedor configurado)'),
                    ])
                    ->columns(2),
            ]);
    }

    public function save(): void
    {
        $data = $this->form->getState();

        Configuration::where('id', 1)->update($data);

        Notification::make()
            ->title('Configuración guardada correctamente')
            ->success()
            ->send();
    }
}
