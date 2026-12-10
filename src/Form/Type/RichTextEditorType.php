<?php

declare(strict_types=1);

namespace App\Form\Type;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\CallbackTransformer;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\Form\FormView;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * Rich text field edited with Quill (assets/admin.js).
 *
 * The HTML is sanitized both ways: when it is submitted (sanitize_html option)
 * and when stored content is loaded back into the editor, because the editor
 * parses it in the admin's page.
 *
 * @extends AbstractType<array<string, string>>
 */
class RichTextEditorType extends AbstractType
{
    public function __construct(
        #[Autowire(service: 'html_sanitizer.sanitizer.app.rich_text_sanitizer')]
        private readonly HtmlSanitizerInterface $richTextSanitizer,
    ) {
    }

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder->addModelTransformer(new CallbackTransformer(
            fn (mixed $html): mixed => is_string($html) ? $this->richTextSanitizer->sanitize($html) : $html,
            fn (mixed $html): mixed => $html,
        ));
    }

    public function buildView(FormView $view, FormInterface $form, array $options): void
    {
        $view->vars['attr']['class'] = trim(($view->vars['attr']['class'] ?? '') . ' rich-text-editor');
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'attr' => ['class' => 'rich-text-editor'],
            'sanitize_html' => true,
            'sanitizer' => 'app.rich_text_sanitizer',
        ]);
    }

    public function getParent(): string
    {
        return TextareaType::class;
    }
}
