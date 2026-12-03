import * as React from 'react';
import { useFieldArray, useForm } from 'react-hook-form';
import { zodResolver } from '@hookform/resolvers/zod';
import { FileText, Plus, Upload, X } from 'lucide-react';
import { z } from 'zod';
import {
  Attachment,
  AttachmentAction,
  AttachmentActions,
  AttachmentContent,
  AttachmentDescription,
  AttachmentMedia,
  AttachmentTitle,
  AttachmentTrigger,
} from '@/components/ui/attachment';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Field, FieldContent, FieldLabel, FieldTitle } from '@/components/ui/field';
import {
  Form,
  FormControl,
  FormField,
  FormItem,
  FormLabel,
  FormMessage,
} from '@/components/ui/form';
import { Input } from '@/components/ui/input';
import { RadioGroup, RadioGroupItem } from '@/components/ui/radio-group';
import {
  Select,
  SelectContent,
  SelectItem,
  SelectTrigger,
  SelectValue,
} from '@/components/ui/select';
import { Textarea } from '@/components/ui/textarea';
import { cn } from '@/lib/utils';

const CHOICES_CLASS = 'codru-ui__choices';

const SOCIAL_LINK_PATTERN = /^(https?:\/\/)?[^\s.]+(\.[^\s.]+)+$/i;

const fileExtension = (file) => file.name.split('.').pop().toLowerCase();

const formatFileSize = (bytes) => {
  if (bytes < 1024 * 1024) {
    return `${Math.max(1, Math.round(bytes / 1024))} KB`;
  }

  return `${(bytes / (1024 * 1024)).toFixed(1)} MB`;
};

const buildQuestionSchema = (question, copy) => {
  if (question.type === 'checkboxes') {
    const schema = z.array(z.string());

    return question.required ? schema.min(1, copy.required) : schema;
  }

  const schema = z.string().trim();

  return question.required ? schema.min(1, copy.required) : schema;
};

const buildSchema = ({ questions, maxFileSize, allowedExtensions, copy }) => {
  const answers = Object.fromEntries(
    questions.map((question) => [question.id, buildQuestionSchema(question, copy)]),
  );

  return z.object({
    name: z.string().trim().min(1, copy.required),
    email: z.string().trim().min(1, copy.required).email(copy.invalidEmail),
    phone: z
      .string()
      .trim()
      .min(1, copy.required)
      .regex(/^[+()\d\s.-]{6,}$/, copy.invalidPhone),
    social_links: z.array(z.object({ url: z.string().trim() })).superRefine((links, context) => {
      links.forEach(({ url }, index) => {
        if (url !== '' && !SOCIAL_LINK_PATTERN.test(url)) {
          context.addIssue({ code: 'custom', message: copy.invalidUrl, path: [index, 'url'] });
        }
      });

      // Extra rows left blank are ignored, but at least one link is required.
      if (links.every(({ url }) => url === '')) {
        context.addIssue({ code: 'custom', message: copy.required, path: [0, 'url'] });
      }
    }),
    cv: z
      .custom((value) => value instanceof File, copy.required)
      .refine((file) => allowedExtensions.includes(fileExtension(file)), copy.invalidFileType)
      .refine((file) => file.size <= maxFileSize, copy.fileTooLarge),
    answers: z.object(answers),
    consent: z.boolean().refine(Boolean, copy.consentRequired),
  });
};

const buildDefaultValues = (questions) => ({
  name: '',
  email: '',
  phone: '',
  social_links: [{ url: '' }],
  cv: undefined,
  answers: Object.fromEntries(
    questions.map((question) => [question.id, question.type === 'checkboxes' ? [] : '']),
  ),
  consent: false,
});

const buildRequestBody = ({ values, jobId, honeypot }) => {
  const body = new FormData();

  body.append('job_id', jobId);
  body.append('name', values.name);
  body.append('email', values.email);
  body.append('phone', values.phone);
  // Blank rows are sent too, so server errors line up with the row they belong to.
  values.social_links.forEach(({ url }) => body.append('social_links[]', url));
  body.append('cv', values.cv);
  body.append('consent', values.consent ? '1' : '');
  body.append('website', honeypot);

  Object.entries(values.answers).forEach(([id, answer]) => {
    if (Array.isArray(answer)) {
      answer.forEach((choice) => body.append(`answers[${id}][]`, choice));
      return;
    }

    body.append(`answers[${id}]`, answer);
  });

  return body;
};

function RequiredLabel({ required, children }) {
  return (
    <FormLabel>
      {children}
      {required ? <span aria-hidden="true"> *</span> : null}
    </FormLabel>
  );
}

function ChoiceCard({ id, label, children }) {
  return (
    <FieldLabel htmlFor={id} className="codru-choice-card">
      <Field orientation="horizontal">
        <FieldContent>
          <FieldTitle>{label}</FieldTitle>
        </FieldContent>
        {children}
      </Field>
    </FieldLabel>
  );
}

function QuestionControl({ question, field, placeholder }) {
  if (question.type === 'textarea') {
    return (
      <FormControl>
        <Textarea rows={5} maxLength={5000} {...field} />
      </FormControl>
    );
  }

  if (question.type === 'select') {
    return (
      <Select onValueChange={field.onChange} value={field.value}>
        <FormControl>
          <SelectTrigger ref={field.ref} onBlur={field.onBlur}>
            <SelectValue placeholder={placeholder} />
          </SelectTrigger>
        </FormControl>
        <SelectContent className="codru-ui" sideOffset={8}>
          {question.options.map((option) => (
            <SelectItem key={option} value={option}>
              {option}
            </SelectItem>
          ))}
        </SelectContent>
      </Select>
    );
  }

  if (question.type === 'radio') {
    return (
      <FormControl>
        <RadioGroup className="codru-ui__segments" onValueChange={field.onChange} value={field.value} ref={field.ref}>
          {question.options.map((option, index) => (
            <label key={option} className="codru-segment" htmlFor={`${question.id}-${index}`}>
              <RadioGroupItem className="sr-only" value={option} id={`${question.id}-${index}`} />
              {option}
            </label>
          ))}
        </RadioGroup>
      </FormControl>
    );
  }

  if (question.type === 'checkboxes') {
    const toggle = (option, checked) => {
      field.onChange(checked ? [...field.value, option] : field.value.filter((value) => value !== option));
    };

    return (
      <FormControl>
        <div className={CHOICES_CLASS}>
          {question.options.map((option, index) => (
            <ChoiceCard key={option} id={`${question.id}-${index}`} label={option}>
              <Checkbox
                id={`${question.id}-${index}`}
                ref={index === 0 ? field.ref : undefined}
                checked={field.value.includes(option)}
                onCheckedChange={(checked) => toggle(option, checked === true)}
              />
            </ChoiceCard>
          ))}
        </div>
      </FormControl>
    );
  }

  return (
    <FormControl>
      <Input maxLength={500} {...field} />
    </FormControl>
  );
}

function SocialLinksField({ control, maxLinks, copy }) {
  const { fields, append, remove } = useFieldArray({ control, name: 'social_links' });
  const addButtonRef = React.useRef(null);

  return (
    <div className="grid grid-cols-1 gap-2">
      {fields.map((row, index) => (
        <FormField
          key={row.id}
          control={control}
          name={`social_links.${index}.url`}
          render={({ field }) => (
            <FormItem className={index > 0 ? 'space-y-1' : undefined}>
              {index === 0 ? (
                <RequiredLabel required>{copy.socialLabel}</RequiredLabel>
              ) : (
                <FormLabel className="sr-only">{`${copy.socialRowLabel} ${index + 1}`}</FormLabel>
              )}
              <div className="flex items-center gap-2">
                <FormControl>
                  <Input type="url" inputMode="url" autoComplete={index === 0 ? 'url' : 'off'} maxLength={300} {...field} />
                </FormControl>
                {fields.length > 1 ? (
                  <Button
                    type="button"
                    variant="ghost"
                    size="icon"
                    className="h-9 w-9 shrink-0"
                    aria-label={`${copy.socialRemoveLabel} ${index + 1}`}
                    onClick={() => {
                      remove(index);
                      setTimeout(() => addButtonRef.current?.focus());
                    }}
                  >
                    <X aria-hidden="true" />
                  </Button>
                ) : null}
              </div>
              <FormMessage />
            </FormItem>
          )}
        />
      ))}

      <p className="m-0 text-[0.8rem] text-muted-foreground">{copy.socialHint}</p>

      {fields.length < maxLinks ? (
        <Button
          ref={addButtonRef}
          type="button"
          variant="ghost"
          className="h-8 justify-self-start px-2 hover:bg-white/10 hover:text-white"
          onClick={() => append({ url: '' })}
        >
          <Plus aria-hidden="true" />
          {copy.socialAddLabel}
        </Button>
      ) : null}
    </div>
  );
}

function CvField({ field, error, allowedExtensions, copy, isSubmitting, onSelect, onRemove }) {
  const inputRef = React.useRef(null);
  const file = field.value;

  const input = (
    <input
      ref={inputRef}
      type="file"
      hidden
      accept={allowedExtensions.map((extension) => `.${extension}`).join(',')}
      onChange={(event) => {
        const selected = event.target.files?.[0];

        // Clearing the input lets the same file be picked again after removing it.
        event.target.value = '';

        if (selected) {
          onSelect(selected);
        }
      }}
    />
  );

  if (!(file instanceof File)) {
    return (
      <>
        {input}
        <Attachment state="idle" className="w-full rounded-lg bg-transparent text-white hover:bg-white/10">
          <AttachmentMedia className="rounded-md bg-codru-accent text-black">
            <Upload aria-hidden="true" />
          </AttachmentMedia>
          <AttachmentContent>
            <AttachmentTitle>{copy.cvPickLabel}</AttachmentTitle>
            <AttachmentDescription>{copy.cvHint}</AttachmentDescription>
          </AttachmentContent>
          <FormControl>
            <AttachmentTrigger ref={field.ref} onBlur={field.onBlur} onClick={() => inputRef.current?.click()} />
          </FormControl>
        </Attachment>
      </>
    );
  }

  const state = error ? 'error' : isSubmitting ? 'uploading' : 'done';

  return (
    <>
      {input}
      <Attachment
        state={state}
        className={cn('w-full rounded-lg', state === 'error' ? 'bg-transparent text-white' : 'bg-white text-codru-main')}
      >
        <AttachmentMedia className={cn('rounded-md', state !== 'error' && 'bg-codru-accent text-black')}>
          <FileText aria-hidden="true" />
        </AttachmentMedia>
        <AttachmentContent>
          <AttachmentTitle>{file.name}</AttachmentTitle>
          <AttachmentDescription className={cn(state !== 'error' && 'text-codru-main/70')}>
            {error || `${fileExtension(file).toUpperCase()} · ${formatFileSize(file.size)}`}
          </AttachmentDescription>
        </AttachmentContent>
        <AttachmentActions>
          <AttachmentAction
            ref={field.ref}
            aria-label={`${copy.cvRemoveLabel}: ${file.name}`}
            disabled={isSubmitting}
            onClick={onRemove}
          >
            <X aria-hidden="true" />
          </AttachmentAction>
        </AttachmentActions>
      </Attachment>
    </>
  );
}

export function JobApplicationForm({
  endpoint,
  jobId,
  questions = [],
  maxFileSize,
  allowedExtensions = [],
  maxSocialLinks = 5,
  privacyUrl = '',
  copy,
}) {
  const [status, setStatus] = React.useState('idle');
  const [submitError, setSubmitError] = React.useState('');
  const honeypotRef = React.useRef(null);
  const successRef = React.useRef(null);

  const schema = React.useMemo(
    () => buildSchema({ questions, maxFileSize, allowedExtensions, copy }),
    [questions, maxFileSize, allowedExtensions, copy],
  );

  const form = useForm({
    resolver: zodResolver(schema),
    defaultValues: buildDefaultValues(questions),
  });

  React.useEffect(() => {
    if (status === 'sent') {
      successRef.current?.focus();
    }
  }, [status]);

  const onSubmit = async (values) => {
    setSubmitError('');

    try {
      const response = await fetch(endpoint, {
        method: 'POST',
        credentials: 'same-origin',
        body: buildRequestBody({ values, jobId, honeypot: honeypotRef.current?.value ?? '' }),
      });

      if (response.ok) {
        setStatus('sent');
        return;
      }

      const payload = await response.json().catch(() => null);

      Object.entries(payload?.data?.fields ?? {}).forEach(([name, message]) => {
        form.setError(name, { type: 'server', message });
      });

      setSubmitError(payload?.message || copy.submitError);
    } catch {
      setSubmitError(copy.submitError);
    }
  };

  if (status === 'sent') {
    return (
      <div className="codru-ui codru-job-form codru-job-form--sent" role="status" tabIndex={-1} ref={successRef}>
        <h3 className="codru-job-form__sent-title">{copy.successTitle}</h3>
        <p className="codru-job-form__sent-text">{copy.successText}</p>
      </div>
    );
  }

  return (
    <div className="codru-ui codru-job-form">
      <Form {...form}>
        <form onSubmit={form.handleSubmit(onSubmit)} className="grid grid-cols-1 gap-6" noValidate>
          <input
            ref={honeypotRef}
            className="codru-job-form__honeypot"
            type="text"
            name="website"
            tabIndex={-1}
            autoComplete="off"
            aria-hidden="true"
          />

          <FormField
            control={form.control}
            name="name"
            render={({ field }) => (
              <FormItem>
                <RequiredLabel required>{copy.nameLabel}</RequiredLabel>
                <FormControl>
                  <Input
                    autoComplete="name"
                    maxLength={200}
                    {...field}
                  />
                </FormControl>
                <FormMessage />
              </FormItem>
            )}
          />

          <div className="grid gap-6 sm:grid-cols-2">
            <FormField
              control={form.control}
              name="email"
              render={({ field }) => (
                <FormItem>
                  <RequiredLabel required>{copy.emailLabel}</RequiredLabel>
                  <FormControl>
                    <Input
                      type="email"
                      autoComplete="email"
                      maxLength={200}
                      {...field}
                    />
                  </FormControl>
                  <FormMessage />
                </FormItem>
              )}
            />

            <FormField
              control={form.control}
              name="phone"
              render={({ field }) => (
                <FormItem>
                  <RequiredLabel required>{copy.phoneLabel}</RequiredLabel>
                  <FormControl>
                    <Input
                      type="tel"
                      autoComplete="tel"
                      maxLength={40}
                      {...field}
                    />
                  </FormControl>
                  <FormMessage />
                </FormItem>
              )}
            />
          </div>

          <SocialLinksField control={form.control} maxLinks={maxSocialLinks} copy={copy} />

          <FormField
            control={form.control}
            name="cv"
            render={({ field, fieldState }) => {
              const hasFile = field.value instanceof File;

              return (
                <FormItem>
                  <RequiredLabel required>{copy.cvLabel}</RequiredLabel>
                  <CvField
                    field={field}
                    error={fieldState.error?.message}
                    allowedExtensions={allowedExtensions}
                    copy={copy}
                    isSubmitting={form.formState.isSubmitting}
                    onSelect={(file) => {
                      field.onChange(file);
                      form.trigger('cv');
                    }}
                    onRemove={() => {
                      field.onChange(undefined);
                      form.clearErrors('cv');
                      setTimeout(() => form.setFocus('cv'));
                    }}
                  />
                  {hasFile ? null : <FormMessage />}
                </FormItem>
              );
            }}
          />

          {questions.map((question) => (
            <FormField
              key={question.id}
              control={form.control}
              name={`answers.${question.id}`}
              render={({ field }) => (
                <FormItem>
                  <RequiredLabel required={question.required}>{question.label}</RequiredLabel>
                  <QuestionControl question={question} field={field} placeholder={copy.selectPlaceholder} />
                  <FormMessage />
                </FormItem>
              )}
            />
          ))}

          <FormField
            control={form.control}
            name="consent"
            render={({ field }) => (
              <FormItem>
                <div className="flex items-start gap-2">
                  <FormControl>
                    <Checkbox
                      className="mt-0.5"
                      checked={field.value}
                      onCheckedChange={(checked) => field.onChange(checked === true)}
                      ref={field.ref}
                    />
                  </FormControl>
                  <FormLabel className="codru-ui__choice">
                    {copy.consentBefore}
                    {privacyUrl ? (
                      <a href={privacyUrl} target="_blank" rel="noopener noreferrer">
                        {copy.privacyLabel}
                      </a>
                    ) : (
                      copy.privacyLabel
                    )}
                    {copy.consentAfter}
                  </FormLabel>
                </div>
                <FormMessage />
              </FormItem>
            )}
          />

          {submitError ? (
            <p className="codru-job-form__error" role="alert">
              {submitError}
            </p>
          ) : null}

          <Button
            type="submit"
            className="h-auto w-full rounded-[50px] px-[15px] py-2 text-lg font-semibold"
            disabled={form.formState.isSubmitting}
          >
            {form.formState.isSubmitting ? copy.submittingLabel : copy.submitLabel}
          </Button>
        </form>
      </Form>
    </div>
  );
}
