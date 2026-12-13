<?php

namespace MarcoKoepfli\LaravelPatrol\Analyzers;

use PhpParser\Error;
use PhpParser\Node;
use PhpParser\NodeFinder;
use PhpParser\NodeTraverser;
use PhpParser\NodeVisitor\NameResolver;
use PhpParser\Parser;
use PhpParser\ParserFactory;

class FileAnalyzer
{
    private Parser $parser;

    private NodeFinder $finder;

    public function __construct()
    {
        $this->parser = (new ParserFactory)->createForNewestSupportedVersion();
        $this->finder = new NodeFinder;
    }

    /**
     * Returns the AST with resolved names, or null on syntax errors.
     *
     * @return list<Node\Stmt>|null
     */
    public function parse(string $code): ?array
    {
        try {
            $ast = $this->parser->parse($code);
        } catch (Error) {
            return null;
        }

        if ($ast === null) {
            return null;
        }

        $traverser = new NodeTraverser;
        $traverser->addVisitor(new NameResolver);

        /** @var list<Node\Stmt> */
        return $traverser->traverse($ast);
    }

    /**
     * @param  Node|Node[]  $nodes
     * @return list<Node>
     */
    public function findNodes(Node|array $nodes, callable $filter): array
    {
        return $this->finder->find($nodes, $filter);
    }

    /**
     * @template T of Node
     *
     * @param  Node|Node[]  $nodes
     * @param  class-string<T>  $class
     * @return list<T>
     */
    public function findInstanceOf(Node|array $nodes, string $class): array
    {
        return $this->finder->findInstanceOf($nodes, $class);
    }

    /**
     * @param  Node|Node[]  $nodes
     * @param  string|string[]  $names
     * @return list<Node\Expr\FuncCall>
     */
    public function findFunctionCalls(Node|array $nodes, string|array $names): array
    {
        $names = array_map('strtolower', (array) $names);

        /** @var list<Node\Expr\FuncCall> */
        return $this->findNodes($nodes, fn (Node $node) => $node instanceof Node\Expr\FuncCall
            && $node->name instanceof Node\Name
            && in_array($node->name->toLowerString(), $names, true)
            && ! $node->isFirstClassCallable());
    }

    /**
     * Matches on the short class name, so DB::raw() is found with or without an import.
     * Pass null as class to match any.
     *
     * @param  Node|Node[]  $nodes
     * @param  string|string[]|null  $methods
     * @return list<Node\Expr\StaticCall>
     */
    public function findStaticCalls(Node|array $nodes, ?string $class, string|array|null $methods = null): array
    {
        /** @var list<Node\Expr\StaticCall> */
        return $this->findNodes($nodes, fn (Node $node) => $node instanceof Node\Expr\StaticCall
            && $node->class instanceof Node\Name
            && ($class === null || $node->class->getLast() === $class)
            && $node->name instanceof Node\Identifier
            && ($methods === null || in_array($node->name->name, (array) $methods, true))
            && ! $node->isFirstClassCallable());
    }

    /**
     * @param  Node|Node[]  $nodes
     * @param  string|string[]  $methods
     * @return list<Node\Expr\MethodCall|Node\Expr\NullsafeMethodCall>
     */
    public function findMethodCalls(Node|array $nodes, string|array $methods): array
    {
        /** @var list<Node\Expr\MethodCall|Node\Expr\NullsafeMethodCall> */
        return $this->findNodes($nodes, fn (Node $node) => ($node instanceof Node\Expr\MethodCall || $node instanceof Node\Expr\NullsafeMethodCall)
            && $node->name instanceof Node\Identifier
            && in_array($node->name->name, (array) $methods, true)
            && ! $node->isFirstClassCallable());
    }

    /**
     * @param  Node|Node[]  $nodes
     * @return list<Node\Stmt\Class_>
     */
    public function classes(Node|array $nodes): array
    {
        return $this->findInstanceOf($nodes, Node\Stmt\Class_::class);
    }

    public function countStatements(Node\Stmt\ClassMethod $method): int
    {
        $wrappers = [
            Node\Stmt\Nop::class,
            Node\Stmt\Else_::class,
            Node\Stmt\ElseIf_::class,
            Node\Stmt\Catch_::class,
            Node\Stmt\Finally_::class,
            Node\Stmt\Case_::class,
        ];

        return count($this->findNodes(
            $method->stmts ?? [],
            fn (Node $node) => $node instanceof Node\Stmt && ! in_array($node::class, $wrappers, true),
        ));
    }
}
