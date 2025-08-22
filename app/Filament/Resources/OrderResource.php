<?php

namespace App\Filament\Resources;

use App\Filament\Resources\OrderResource\Pages;
use App\Filament\Resources\OrderResource\RelationManagers;
use App\Models\Order;
use App\Models\OrderItem;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\Section;
use Filament\Infolists\Components\TextEntry;
use Filament\Infolists\Infolist;
use Filament\Resources\Resource;
use Filament\Support\Enums\FontFamily;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Enums\IconPosition;
use Filament\Tables;
use Filament\Tables\Table;
use PhpParser\Builder;


class OrderResource extends Resource
{
    protected static ?string $model = Order::class;

    protected static ?string $navigationIcon = 'heroicon-o-rectangle-stack';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make([
                    Forms\Components\Select::make('user_id')
                        ->relationship('user', 'name')
                        ->label('User')
                        ->required(),
                    Forms\Components\TextInput::make('payment_method')
                        ->maxLength(255)
                        ->default(null),
                    Forms\Components\TextInput::make('payment_status')
                        ->maxLength(255)
                        ->default(null),
                    Forms\Components\Radio::make('status')
                        ->options([
                            'new' => 'new',
                            'processing' => 'processing',
                            'completed' => 'completed',
                            'declined' => 'declined',
                            'cancelled' => 'cancelled',
                        ])
                        ->default('new')
                        ->columns(2)
                        ->required(),
                ])->columnSpan(1),
                Forms\Components\Section::make([
                    Forms\Components\TextInput::make('currency')
                        ->maxLength(255)
                        ->default(null),
                    Forms\Components\TextInput::make('shipping_amount')
                        ->numeric()
                        ->default(null),
                    Forms\Components\TextInput::make('shipping_method')
                        ->maxLength(255)
                        ->default(null)
                ])->columnSpan(1),
                Forms\Components\RichEditor::make('notes')
                    ->columnSpanFull()
                    ->required()
                    ->fileAttachmentsDirectory('Orders'),
                Forms\Components\TextInput::make('grand_total')
                    ->numeric()
                    ->default(null),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('user_id')
                    ->numeric()
                    ->sortable(),
                Tables\Columns\TextColumn::make('payment_method')
                    ->searchable(),
                Tables\Columns\TextColumn::make('payment_status')
                    ->searchable(),
                Tables\Columns\TextColumn::make('status'),

                Tables\Columns\TextColumn::make('shipping_amount')
                    ->numeric()
                    ->money('USD')
                    ->sortable(),
                Tables\Columns\TextColumn::make('shipping_method')
                    ->searchable(),
                Tables\Columns\TextColumn::make('grand_total')
                    ->money('USD')
                    ->sortable(),
                Tables\Columns\TextColumn::make('items_count')
                    ->counts('items')
                    ->label('Items count'),
                Tables\Columns\TextColumn::make('total_amount')
                    ->numeric()
                    ->money('USD')
                    ->label('Total amount'),
                Tables\Columns\TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                //
            ])
            ->actions([
                Tables\Actions\ActionGroup::make([
                    Tables\Actions\EditAction::make(),
                    Tables\Actions\DeleteAction::make(),
                    Tables\Actions\ViewAction::make(),
                ])
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function infolist(Infolist $infolist): Infolist
    {
        return $infolist
            ->schema([
                Section::make('User Infrormantion')
                    ->schema([
                        TextEntry::make('id')
                            ->label('ID')
                            ->columnSpan(3),
                        TextEntry::make('user.email')
                            ->label('User\'s Email')
                            ->icon('heroicon-m-envelope')
                            ->iconPosition(IconPosition::After)
                            ->iconColor('primary')
                            ->fontFamily(FontFamily::Serif)
                            ->copyable()
                            ->copyMessage('Copied!')
                            ->copyMessageDuration(1500)
                            ->columnSpan(3),
                    ])->columns(6),
                Section::make('Order Information')
                    ->schema([
                        TextEntry::make('user_id')
                            ->label('User ID')
                            ->columnSpan(2),
                        TextEntry::make('payment_method')
                            ->label('Payment Method')
                            ->columnSpan(2),
                        TextEntry::make('payment_status')
                            ->label('Payment Status')
                            ->columnSpan(2),
                        TextEntry::make('status')
                            ->label('Status')
                            ->badge()
                            ->color(fn(string $state): string => match ($state) {
                                'new' => 'success',
                                'processing' => 'warning',
                                'completed' => 'gray',
                                'declined' => 'danger',
                                'cancelled' => 'alert'
                            })
                            ->columnSpan(2),
                        TextEntry::make('shipping_amount')
                            ->label('Shipping Amount')
                            ->columnSpan(2)
                            ->money('USD'),
                        TextEntry::make('shipping_method')
                            ->label('Shipping Method')
                            ->columnSpan(2),
                        TextEntry::make('notes')
                            ->label('Notes')
                            ->columnSpan(2)
                            ->formatStateUsing(fn($state) => strip_tags($state)),
                        TextEntry::make('grand_total')
                            ->label('Grand Total')
                            ->columnSpan(2)
                            ->money('USD'),
                    ])->columns(16),
                Section::make('Item\'s Information')
                    ->schema([
                        RepeatableEntry::make('items')
                        ->schema([
                            TextEntry::make('id')
                            ->label('ID'),
                            TextEntry::make('product.name')
                                ->label('Product Name'),
                            TextEntry::make('quantity')
                                ->label('Quantity'),
                            TextEntry::make('unit_amount')
                                ->label('Price')
                                ->money('USD'),
                            TextEntry::make('total_amount')
                                ->label('Total Price')
                                ->money('USD'),
                        ])
                            ->columns(3), // optional layout
                    ]),
                Section::make('Address Information')
                    ->schema([
                        TextEntry::make('Address.order_id')
                            ->label('Order ID')
                            ->columnSpan(4),
                        TextEntry::make('Address.first_name')
                            ->label('First Name')
                            ->size(TextEntry\TextEntrySize::Large)
                            ->weight(FontWeight::Bold)
                            ->columnSpan(4),
                        TextEntry::make('Address.last_name')
                            ->label('Last Name')
                            ->size(TextEntry\TextEntrySize::Large)
                            ->weight(FontWeight::Bold)
                            ->columnSpan(4),
                        TextEntry::make('Address.phone')
                            ->label('Phone')
                            ->columnSpan(4),
                        TextEntry::make('Address.street_address')
                            ->label('Street Address')
                            ->columnSpan(4),
                        TextEntry::make('Address.city')
                            ->label('City')
                            ->columnSpan(4),
                        TextEntry::make('Address.state')
                            ->label('State')
                            ->columnSpan(4),
                        TextEntry::make('Address.zip_code')
                            ->label('Zip Code')
                            ->columnSpan(4),
                    ])->columns(16),
            ]);
    }


    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListOrders::route('/'),
            'create' => Pages\CreateOrder::route('/create'),
            'view' => Pages\ViewOrder::route('/{record}'),
            'edit' => Pages\EditOrder::route('/{record}/edit'),
        ];
    }
}
