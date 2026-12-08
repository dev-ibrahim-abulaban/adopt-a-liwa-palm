<?php

namespace App\Filament\Resources\Adoptions\Tables;

use App\Actions\CancelAdoption;
use App\Actions\ConfirmPayment;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Adoption;
use App\Support\WhatsApp;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class AdoptionsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->modifyQueryUsing(fn ($query) => $query->with(['palm', 'plan']))
            ->columns([
                TextColumn::make('created_at')->label('Requested')->since()->sortable(),
                TextColumn::make('visitor_name')->label('Visitor')->searchable()
                    ->description(fn (Adoption $record) => $record->gift_for ? 'Gift for '.$record->gift_for : null),
                TextColumn::make('contact')->label('Contact')
                    ->getStateUsing(fn (Adoption $record) => $record->visitor_phone ?: $record->visitor_email)->copyable(),
                TextColumn::make('palm.variety_en')->label('Palm')
                    ->formatStateUsing(fn ($state, Adoption $record) => '#'.$record->palm->number.' '.$state),
                TextColumn::make('plan.name_en')->label('Plan')->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('payment_method')->label('Pays by')->badge()->color('gray')
                    ->formatStateUsing(fn (PaymentMethod $state) => $state === PaymentMethod::Link ? 'Link' : 'Cash'),
                TextColumn::make('amount_aed')->label('Amount')->money('AED')->sortable(),
                TextColumn::make('payment_status')->label('Payment')->badge()
                    ->formatStateUsing(fn (PaymentStatus $state) => ucfirst($state->value)),
                TextColumn::make('confirmed_at')->label('Confirmed')->dateTime('j M Y')->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('payment_status')->label('Payment')
                    ->options(collect(PaymentStatus::cases())->mapWithKeys(fn ($s) => [$s->value => ucfirst($s->value)])),
            ])
            ->recordActions([
                Action::make('confirm')
                    ->label('Confirm payment')->icon(Heroicon::OutlinedCheckCircle)->color('success')
                    ->visible(fn (Adoption $record) => $record->payment_status === PaymentStatus::Pending)
                    ->modalHeading(fn (Adoption $record) => 'Payment received from '.$record->visitor_name.'?')
                    ->modalDescription('Confirm only once the money is in the family\'s account or in hand. The visitor\'s page then shows the certificate.')
                    ->fillForm(fn (Adoption $record) => ['amount_aed' => $record->amount_aed])
                    ->schema([
                        TextInput::make('amount_aed')->label('Amount received')->prefix('AED')->numeric()->minValue(1)->required(),
                    ])
                    ->action(function (Adoption $record, array $data) {
                        (new ConfirmPayment)($record, $data['amount_aed'], auth()->user());
                        Notification::make()->title('Payment confirmed. The palm is adopted.')->success()->send();
                    }),
                ActionGroup::make([
                    Action::make('whatsapp')->label('Message on WhatsApp')->icon(Heroicon::OutlinedChatBubbleLeftRight)
                        ->visible(fn (Adoption $record) => filled($record->visitor_phone))
                        ->url(fn (Adoption $record) => WhatsApp::link($record->visitor_phone, WhatsApp::adoptionMessage($record)), shouldOpenInNewTab: true),
                    Action::make('visitor_page')->label("Visitor's page")->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                        ->url(fn (Adoption $record) => route('adoptions.show', ['locale' => $record->locale, 'adoption' => $record]), shouldOpenInNewTab: true),
                    EditAction::make()->label('Edit contact'),
                    Action::make('cancel')->label('Cancel request')->icon(Heroicon::OutlinedXCircle)->color('danger')
                        ->visible(fn (Adoption $record) => $record->payment_status !== PaymentStatus::Cancelled)
                        ->requiresConfirmation()
                        ->modalDescription('The palm becomes available to other visitors again.')
                        ->action(function (Adoption $record) {
                            (new CancelAdoption)($record);
                            Notification::make()->title('Request cancelled. The palm is free again.')->send();
                        }),
                ]),
            ]);
    }
}
