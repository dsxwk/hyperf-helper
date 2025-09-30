<?php

declare(strict_types=1);

namespace Dsxwk\Framework\HyperfHelper\Request;

use Hyperf\Context\Context;
use Hyperf\Contract\ValidatorInterface;
use Hyperf\HttpServer\Router\Dispatched;
use Hyperf\Validation\Contract\ValidatorFactoryInterface as ValidationFactory;
use Hyperf\Validation\Request\FormRequest;

abstract class BaseFormRequest extends FormRequest
{
    protected bool $isCurrentRules = true;

    /**
     * 保存当前的验证规则
     */
    protected array $currentRules = [];

    public function __construct(protected $container)
    {
        if (!empty($action = $this->getAction())) $this->scene($action)->validateResolved();

        return parent::__construct($container);
    }

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     */
    public function rules(): array
    {
        return $this->isCurrentRules ? $this->currentRules : [];
    }

    /**
     * 验证场景规则
     *
     * @return array
     */
    public function sceneRules(): array
    {
        return [];
    }

    /**
     * 自定义场景验证规则
     *
     * @param string $scene
     *
     * @return $this
     */
    public function scene(string $scene): static
    {
        if ($this->isCurrentRules) {
            // 清空当前规则
            $this->currentRules = [];
            // 设置新的规则
            $this->currentRules = $this->sceneRules()[$scene] ?? [];
        }

        Context::set($this->getContextValidatorKey('scene'), $scene);

        return $this;
    }

    /**
     * Create the default validator instance.
     */
    protected function createDefaultValidator(ValidationFactory $factory): ValidatorInterface
    {
        return $factory->make(
            $this->validationData(),
            $this->isCurrentRules ? $this->currentRules : $this->getRules(),
            $this->messages(),
            $this->attributes()
        );
    }

    /**
     * 获取当前请求方法
     *
     * @return mixed|string
     */
    private function getAction(): mixed
    {
        $dispatched = $this->getAttribute(Dispatched::class);
        if (!$dispatched || !$dispatched->isFound()) return '';
        $callback = $dispatched->handler->callback;

        return is_array($callback) ? $callback[1] : '__invoke';
    }
}